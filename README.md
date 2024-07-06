# WP Headless Starter

The small set of things you end up writing every time you use WordPress as a headless CMS behind Next.js, Astro, Nuxt or SvelteKit.

## What you get

| Feature | Details |
|---------|---------|
| `GET /wp-json/headless/v1/site` | Name, description, logo, icon, language, front page ID |
| `GET /wp-json/headless/v1/menu/<location>` | Nested menu tree with relative `path` for internal links |
| `GET /wp-json/headless/v1/node?path=/about/team` | Resolves any front-end path to its post or page, embedded, in one request |
| CORS | Allows your front-end origin, plus `localhost:3000` and `:5173` on local/dev environments |
| Previews | The editor's Preview button opens `<frontend>/api/preview?secret=…&id=…&type=…` |
| Permalinks | "View post" links in the admin point to the front end |
| Revalidation | On publish/update/unpublish, POSTs `{ secret, paths }` to `<frontend>/api/revalidate` |

## Setup

1. Copy to `wp-content/plugins/wp-headless-starter` and activate
2. Set the front-end URL and a shared secret under **Settings → Headless**, or in `wp-config.php`:

```php
define( 'HEADLESS_FRONTEND_URL', 'https://www.example.com' );
define( 'HEADLESS_REVALIDATE_SECRET', 'a-long-random-string' );
```

### Next.js App Router example

```ts
// app/api/revalidate/route.ts
import { revalidatePath } from 'next/cache';

export async function POST(req: Request) {
  const { secret, paths } = await req.json();
  if (secret !== process.env.WP_REVALIDATE_SECRET) {
    return Response.json({ ok: false }, { status: 401 });
  }
  paths.forEach((p: string) => revalidatePath(p));
  return Response.json({ ok: true, paths });
}
```

## Filters

- `wphs_allowed_origins`: add more CORS origins
- `wphs_revalidate_paths`: change which paths are revalidated for a post
- `wphs_rewrite_permalinks`: rewrite permalinks on the front end too (default: admin only)

## Requirements

- Requires: WordPress 6.2+, PHP 8.0+
- Tested up to: WordPress 6.5

## License

GPL-2.0-or-later
