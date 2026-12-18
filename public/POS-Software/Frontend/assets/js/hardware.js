(() => {
  "use strict";
  const enc = new TextEncoder();
  const secure = () => window.isSecureContext || ["localhost", "127.0.0.1"].includes(location.hostname);
  async function connect(device) {
    if (!device || !device.is_enabled) throw new Error("Device is disabled.");
    const cfg =
      typeof device.connection_settings === "string" ? JSON.parse(device.connection_settings || "{}") : device.connection_settings || {};
    if (device.connection_type === "serial") {
      if (!secure() || !navigator.serial)
        throw new Error("Web Serial is unavailable. Use Chrome/Edge on localhost or HTTPS, or use the installed printer driver.");
      const port = await navigator.serial.requestPort();
      await port.open({ baudRate: Number(cfg.baud_rate || 9600) });
      const info = port.getInfo?.() || {};
      await port.close();
      return { connected: true, method: "Web Serial", deviceInfo: info };
    }
    if (device.connection_type === "usb") {
      if (!secure() || !navigator.usb)
        throw new Error("WebUSB is unavailable in this browser/context. Use a supported browser or device driver.");
      const filters = cfg.vendor_id
        ? [{ vendorId: Number(cfg.vendor_id), ...(cfg.product_id ? { productId: Number(cfg.product_id) } : {}) }]
        : null;
      if (!filters) throw new Error("Set the USB vendor ID in this device configuration before testing WebUSB.");
      const usb = await navigator.usb.requestDevice({ filters });
      await usb.open();
      const info = { vendorId: usb.vendorId, productId: usb.productId, productName: usb.productName || "" };
      await usb.close();
      return { connected: true, method: "WebUSB", deviceInfo: info };
    }
    if (device.connection_type === "bluetooth") {
      if (!secure() || !navigator.bluetooth) throw new Error("Web Bluetooth is unavailable in this browser/context.");
      const dev = await navigator.bluetooth.requestDevice({ acceptAllDevices: true, optionalServices: cfg.services || [] });
      const server = await dev.gatt.connect();
      const info = { name: dev.name || "" };
      server.disconnect();
      return { connected: true, method: "Web Bluetooth", deviceInfo: info };
    }
    if (device.connection_type === "keyboard_wedge" && device.device_type === "barcode_scanner")
      return {
        connected: false,
        method: "Keyboard wedge",
        deviceInfo: {
          note: "A keyboard-wedge scanner cannot be electrically verified by the browser. Scan a real barcode into the POS product search field; no Connected state is asserted.",
        },
      };
    if (device.connection_type === "driver" || device.connection_type === "manual")
      return {
        connected: false,
        method: "Operating-system driver/manual",
        deviceInfo: {
          note: "Browser cannot verify driver or manual peripheral status. Use the OS print dialog/device utility; not marked connected.",
        },
      };
    if (device.connection_type === "network")
      throw new Error(
        "Network device reachability cannot be verified directly by this browser-only client. Configure the OS driver or approved local bridge.",
      );
    throw new Error("Unsupported connection type.");
  }
  async function serialWrite(bytes, baudRate = 9600) {
    if (!secure() || !navigator.serial) throw new Error("Web Serial is unavailable.");
    const port = await navigator.serial.requestPort();
    await port.open({ baudRate });
    try {
      const writer = port.writable.getWriter();
      await writer.write(bytes);
      writer.releaseLock();
    } finally {
      await port.close();
    }
  }
  async function printReceipt(text, device) {
    const cfg =
      typeof device?.connection_settings === "string" ? JSON.parse(device.connection_settings || "{}") : device?.connection_settings || {};
    if (device?.connection_type === "serial" && device?.printer_type === "escpos") {
      const init = Uint8Array.from([0x1b, 0x40]),
        body = enc.encode(text + "\n\n\n"),
        cut = Uint8Array.from([0x1d, 0x56, 0x00]);
      const all = new Uint8Array(init.length + body.length + cut.length);
      all.set(init);
      all.set(body, init.length);
      all.set(cut, init.length + body.length);
      await serialWrite(all, Number(cfg.baud_rate || 9600));
      return { connected: true, method: "ESC/POS serial data sent" };
    }
    const w = window.open("", "_blank", "width=420,height=700");
    if (!w) throw new Error("Allow pop-ups to use browser/driver printing.");
    w.document.write(
      "<!doctype html><html><head><title>Receipt</title><style>@page{margin:3mm}body{font:12px monospace;white-space:pre-wrap}</style></head><body></body></html>",
    );
    w.document.body.textContent = text;
    w.document.close();
    w.focus();
    w.print();
    return { connected: false, method: "OS/browser print dialog opened; physical print not confirmed" };
  }
  async function readScale(device) {
    if (!secure() || !navigator.serial) throw new Error("Web Serial is unavailable for this scale.");
    const cfg =
      typeof device.connection_settings === "string" ? JSON.parse(device.connection_settings || "{}") : device.connection_settings || {};
    const port = await navigator.serial.requestPort();
    await port.open({ baudRate: Number(cfg.baud_rate || 9600) });
    let reader;
    try {
      reader = port.readable.getReader();
      let line = "";
      for (let i = 0; i < 8; i++) {
        const part = await Promise.race([reader.read(), new Promise((resolve) => setTimeout(() => resolve({ timeout: true }), 2000))]);
        if (part.timeout) break;
        if (part.done) break;
        line += new TextDecoder().decode(part.value);
        if (/[\r\n]/.test(line)) break;
      }
      const value = line.trim();
      if (!value) throw new Error("No scale data received. Check scale protocol and serial settings.");
      return { connected: true, method: "Serial scale data received", reading: value };
    } finally {
      try {
        await reader?.cancel();
      } catch {}
      try {
        reader?.releaseLock();
      } catch {}
      await port.close();
    }
  }
  async function openCashDrawer(device) {
    if (!device?.cash_drawer_enabled) throw new Error("Cash drawer pulse is not enabled for this device.");
    const cfg =
      typeof device.connection_settings === "string" ? JSON.parse(device.connection_settings || "{}") : device.connection_settings || {};
    const pulse = Uint8Array.from([0x1b, 0x70, 0x00, 0x19, 0xfa]);
    await serialWrite(pulse, Number(cfg.baud_rate || 9600));
    return { connected: true, method: "ESC/POS drawer pulse sent" };
  }
  function bindBarcodeInput(input, callback) {
    let buffer = "",
      last = 0;
    input.addEventListener("keydown", (e) => {
      const now = Date.now();
      if (now - last > 80) buffer = "";
      last = now;
      if (e.key === "Enter") {
        const code = buffer.trim();
        buffer = "";
        if (code) callback(code);
        return;
      }
      if (e.key.length === 1) buffer += e.key;
    });
  }
  async function test(device) {
    if (device.device_type === "weighing_scale") return readScale(device);
    if (device.device_type === "cash_drawer") return openCashDrawer(device);
    if (device.device_type === "receipt_printer" || device.device_type === "label_printer")
      return printReceipt("POS MASTER\nHardware printer test\nIf this page prints, the selected OS printer path is available.", device);
    return connect(device);
  }
  window.POSHardware = {
    connect,
    test,
    printReceipt,
    openCashDrawer,
    readScale,
    bindBarcodeInput,
    isSupported: () => ({ serial: !!navigator.serial, usb: !!navigator.usb, bluetooth: !!navigator.bluetooth, secure: secure() }),
  };
})();
