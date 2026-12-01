# Cereals Place demo

This is a standalone static storefront. It has no build step or runtime dependencies; the product images are served from the local `assets/` directory.

## Deploy with Vercel

### Connect the Git repository

When importing the repository in Vercel:

1. Set **Root Directory** to `demo/cereals-place`.
2. Select **Other** as the framework preset.
3. Leave the build and install commands unset. The `index.html` file is the site entry point.
4. Deploy. Vercel will serve the page and its local assets from this directory.

### Deploy with the Vercel CLI

Run the commands from this directory:

```powershell
vercel
vercel --prod
```
