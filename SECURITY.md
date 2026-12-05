# Security

Please report suspected security vulnerabilities privately to the package maintainer before public disclosure.

## Security boundaries

- **Host-owned authentication & authorization**: `studeo/content-livewire` delegates caller identity to `Studeo\Content\Contracts\ContentActorResolver` and action/data permissions to `Studeo\Content\Contracts\ContentAuthorizer`, propagating mid-session authorization denials fail-closed.
- **Draft-scoped mutation & locked identity**: Livewire identity properties use `#[Locked]` and all editorial and structural mutations verify via `Studeo\ContentLivewire\Support\DraftTargetGuard` that targets belong to an active `draft` document matching the component's document scope.
- **Fail-closed dual mode**: Public mode emits clean semantic HTML with zero editor wrappers; edit mode activates only with explicit host opt-in, a non-null scalar actor ID, and authorization checks.
- **CSP compatibility**: Gallery and editor markup attaches `Vite::cspNonce()` to inline `<style>` tags, and `dist/content-livewire.js` avoids inline script expressions.
- **Non-destructive installer & environment gating**: `content-livewire:install` refuses `production` and never overwrites host files; `/content-livewire-gallery` is registered strictly in `local` and `testing` environments and emits `noindex, nofollow`.
