<?php

namespace App\Http\Controllers;

use App\Support\SettingsStore;
use Illuminate\Support\Facades\Storage;

class CompanyAssetController extends Controller
{
    public function logo()
    {
        return $this->file(SettingsStore::get('company_logo'));
    }

    public function signature()
    {
        abort_unless(request()->user(), 403);

        return $this->file(SettingsStore::get('signature_path'));
    }

    private function file(?string $path)
    {
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }
}
