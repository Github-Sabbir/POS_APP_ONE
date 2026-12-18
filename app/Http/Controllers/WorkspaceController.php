<?php
namespace App\Http\Controllers;

use App\Services\Branding;

class WorkspaceController extends Controller
{
    private function currentUser(): array
    {
        $user=auth()->user();
        return ['id'=>$user->id,'name'=>$user->name,'email'=>$user->email,'phone'=>$user->phone,'address'=>$user->address,'profile_image'=>$user->profile_image ? asset('storage/'.$user->profile_image) : null,'roles'=>$user->roles()->pluck('name')->values(),'role_permissions'=>$user->roles()->with('permissions:id,key')->get()->flatMap(fn($r)=>$r->permissions->pluck('key'))->unique()->values(),'permissions'=>$user->permissions()->get()->map(fn($p)=>['key'=>$p->key,'allowed'=>(bool)$p->pivot->allowed])->values()];
    }

    /** Cache-busting version that changes automatically whenever an asset file is edited. */
    private function assetVersion(): string
    {
        $files = ['Frontend/assets/css/style.css','Frontend/assets/js/app.js','Frontend/assets/js/api-bridge.js','Frontend/assets/js/invoice.js','Frontend/assets/js/hardware.js','Backend/assets/admin.js','Backend/assets/admin.css'];
        $latest = 0;
        foreach ($files as $f) { $path = public_path('POS-Software/'.$f); if (is_file($path)) $latest = max($latest, filemtime($path)); }
        return (string) $latest;
    }

    private function viewData(): array
    {
        $user = auth()->user();
        $parts = preg_split('/\s+/', trim($user->name)) ?: [];
        $initials = mb_strtoupper(mb_substr($parts[0] ?? 'U', 0, 1).(count($parts) > 1 ? mb_substr(end($parts), 0, 1) : ''));
        $brand = Branding::get();
        return [
            'currentUser' => $this->currentUser(),
            'brand' => $brand,
            'faviconUrl' => $brand['favicon'],
            'userInitials' => $initials,
            'roleLabel' => $user->roles()->pluck('name')->implode(', ') ?: 'User',
            'assetVersion' => $this->assetVersion(),
        ];
    }

    public function pos() { return view('workspace.pos', $this->viewData()); }
    public function admin() { return view('workspace.admin', $this->viewData()); }
}
