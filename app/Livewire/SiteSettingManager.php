<?php

namespace App\Livewire;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;

class SiteSettingManager extends Component
{
    use WithFileUploads;

    public $name;

    public $title;

    public $description;

    public $meta_description;

    public $meta_keywords;

    public $logo;

    public $university_logo;

    public $favicon;

    public $new_logo;

    public $new_university_logo;

    public $new_favicon;

    public function mount()
    {
        $this->authorizeSettingsAccess();

        $settings = SiteSetting::get();
        $this->name = $settings->name;
        $this->title = $settings->title;
        $this->description = $settings->description;
        $this->meta_description = $settings->meta_description;
        $this->meta_keywords = $settings->meta_keywords;
        $this->logo = $settings->logo;
        $this->university_logo = $settings->university_logo;
        $this->favicon = $settings->favicon;
    }

    public function save()
    {
        $this->authorizeSettingsAccess();

        $this->validate([
            'name' => 'required|string|max:255',
            'title' => 'required|string|max:255',
            'new_logo' => 'nullable|image|max:2048',
            'new_university_logo' => 'nullable|image|max:2048',
            'new_favicon' => 'nullable|image|max:1024',
        ]);

        $settings = SiteSetting::get();
        $settings->name = $this->name;
        $settings->title = $this->title;
        $settings->description = $this->description;
        $settings->meta_description = $this->meta_description;
        $settings->meta_keywords = $this->meta_keywords;

        if ($this->new_logo) {
            if ($settings->logo) {
                Storage::disk('public_img')->delete($settings->logo);
            }
            $settings->logo = $this->new_logo->store('', 'public_img');
            $this->logo = $settings->logo;
        }

        if ($this->new_university_logo) {
            if ($settings->university_logo) {
                Storage::disk('public_img')->delete($settings->university_logo);
            }
            $settings->university_logo = $this->new_university_logo->store('', 'public_img');
            $this->university_logo = $settings->university_logo;
        }

        if ($this->new_favicon) {
            if ($settings->favicon) {
                Storage::disk('public_img')->delete($settings->favicon);
            }
            $settings->favicon = $this->new_favicon->store('', 'public_img');
            $this->favicon = $settings->favicon;
        }

        $settings->save();

        session()->flash('message', 'Pengaturan website berhasil diperbarui.');
    }

    public function render()
    {
        $this->authorizeSettingsAccess();

        return view('livewire.site-setting-manager')->layout('layouts.app');
    }

    private function authorizeSettingsAccess(): void
    {
        $user = Auth::user();

        abort_unless($user && ($user->isAdmin() || $user->isKaprodiOrSetara()), 403);
    }
}
