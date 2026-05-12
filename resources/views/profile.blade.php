<x-app-layout>
    <x-slot name="header">
        Perfil
    </x-slot>

    <div class="row">
        <div class="col-12 col-lg-8">
            <livewire:profile.update-profile-information-form />
            <livewire:profile.update-password-form />
        </div>

        <div class="col-12 col-lg-4">
            <livewire:profile.delete-user-form />
        </div>
    </div>
</x-app-layout>
