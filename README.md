# ArtisanPack UI Google Tag Manager

Google Tag Manager container management and UI components for the ArtisanPack UI ecosystem. Uses the shared [`artisanpack-ui/google`](https://github.com/ArtisanPack-UI/google) base package for OAuth2 authentication, token storage/refresh, and scope management, and wraps the GTM API for container, tag, trigger, and variable management.

## Installation

Install the package via Composer:

```bash
composer require artisanpack-ui/google-tag-manager
```

The service provider and `GoogleTagManager` facade are auto-discovered by Laravel. The base [`artisanpack-ui/google`](https://github.com/ArtisanPack-UI/google) package is pulled in automatically.

## Usage

Resolve the GoogleTagManager service from the container using the `googleTagManager()` helper or the `GoogleTagManager` facade:

```php
use ArtisanPackUI\GoogleTagManager\Facades\GoogleTagManager;

$tagManager = googleTagManager();
// or
$tagManager = GoogleTagManager::getFacadeRoot();
```

Container selection, tag/trigger/variable management, and Livewire UI components will be documented here as they ship.

## Contributing

Please [read through the contributing guidelines](CONTRIBUTING.md) to learn more about how you can contribute to this project.
