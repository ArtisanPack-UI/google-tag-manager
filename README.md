# ArtisanPack UI Google Tag Manager

Google Tag Manager container management and UI components for the ArtisanPack UI ecosystem. Ships the client-side container snippet installer, a server-side Tag Manager API client, and Blade / Livewire / React / Vue components for surfacing container and tag data inside your admin UI.

Sits on top of the shared [`artisanpack-ui/google`](https://github.com/ArtisanPack-UI/google) base package for OAuth2 authentication, encrypted token storage, and scope management.

## Installation

```bash
composer require artisanpack-ui/google-tag-manager
```

The service provider and `GoogleTagManager` facade are auto-discovered. The base [`artisanpack-ui/google`](https://github.com/ArtisanPack-UI/google) package is pulled in automatically.

## Quick start

**Client-side container snippet** — set your container ID and drop the directive in your layout:

```env
GTM_CONTAINER_ID=GTM-XXXXXXX
```

```blade
<!DOCTYPE html>
<html>
<head>
    @gtmSnippetHead
</head>
<body>
    @gtmSnippetBody
    {{-- ... --}}
</body>
</html>
```

**Admin components** — after configuring the base [`artisanpack-ui/google`](https://github.com/ArtisanPack-UI/google) package and connecting a user:

```blade
<livewire:google-tag-manager::container-overview
    account-id="123456"
    container-id="654321" />

<livewire:google-tag-manager::tag-list
    account-id="123456"
    container-id="654321"
    workspace-id="1" />
```

React and Vue equivalents ship in `resources/js/`.

## Documentation

Full documentation lives in the [`docs/`](docs/home.md) directory:

- [Home](docs/home.md)
- [Getting Started](docs/getting-started.md)
- [Installation](docs/installation.md)
- [Snippet Installer](docs/snippet.md)
- [Components](docs/components.md) — Livewire, React, Vue
- [CMS Framework Widgets](docs/cms-framework.md)
- [API Reference](docs/api-reference.md)
- [Testing](docs/testing.md)
- [FAQ](docs/faq.md)
- [Contributing](docs/contributing.md)

## Contributing

Please [read through the contributing guidelines](CONTRIBUTING.md) to learn more about how you can contribute to this project.

## License

ArtisanPack UI Google Tag Manager is open-source software licensed under the [MIT license](LICENSE).
