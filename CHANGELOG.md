# ArtisanPack UI GoogleTagManager Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- **CMS framework admin widgets** — `google-tag-manager-container-overview` and `google-tag-manager-tag-list` register automatically when `artisanpack-ui/cms-framework` is installed, both guarded behind the `view_tag_manager` capability. Wrapper classes extend the underlying Livewire components so the CMS renders exactly the same UI.
- **Comprehensive documentation** — full `docs/` tree covering installation, snippet installer, Livewire/React/Vue components, CMS framework widgets, testing, FAQ, and a complete API reference.
- **CMS framework widget test coverage** — new `CmsFrameworkWidgetTest` verifying the interface + Livewire inheritance contracts and the `getWidgetInfo()` payload for both wrappers.

## [1.0.0] - Initial release

- Initial scaffold from the ArtisanPack UI package blueprint.
- Depends on `artisanpack-ui/google` for shared OAuth2, token, and scope management.
- Adds `illuminate/support` support for Laravel 10, 11, 12, and 13.
- Client-side `@gtmSnippet` Blade directive plus React and Vue `GtmSnippet` components emit the standard GTM container snippet with escaped container IDs.
- Server-side `TagManagerClient` wraps Tag Manager API v2 with typed DTOs, pagination, response caching, and error translation.
- Livewire, React, and Vue container overview and tag list components backed by shared fetchers and HTTP routes.
- `tagmanager.readonly` scope contributed to `artisanpack-ui/google` via the `ap.google.scopes` filter hook.

[Unreleased]: https://github.com/ArtisanPack-UI/google-tag-manager/compare/v1.0.0...HEAD
