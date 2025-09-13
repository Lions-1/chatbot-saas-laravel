# NoteTaker Chatbot Integration Guide

## Quick Setup (3 Steps)

### 1. Create Your Site
1. Login to admin panel: `http://localhost/notetaker/public/login`
2. Go to **Sites** → **Create New Site**
3. Enter your domain (e.g., `mywebsite.com`)
4. Save the site

### 2. Customize Your Chatbot
1. Go to **Settings**
2. Select your site
3. Customize:
   - **Primary Color**: Change chatbot theme color
   - **Greeting Message**: First message users see
   - **Position**: bottom-right, bottom-left, etc.
4. Click **Save Settings**

### 3. Add Widget to Your Website
Add this code before the closing `</body>` tag on your website:

```html
<script 
    src="http://localhost/notetaker/public/widget/loader.js" 
    data-notetaker-site-id="YOUR_DOMAIN_HERE"
    data-notetaker-theme="light"
    data-notetaker-position="bottom-right">
</script>
```

**Replace `YOUR_DOMAIN_HERE` with your actual domain from step 1.**

## Example Integration

If your site domain is `mystore.com`, use:

```html
<script 
    src="http://localhost/notetaker/public/widget/loader.js" 
    data-notetaker-site-id="mystore.com"
    data-notetaker-theme="light"
    data-notetaker-position="bottom-right">
</script>
```

## Testing Your Chatbot

1. **Test Demo**: Visit `http://localhost/notetaker/public/demo.html`
2. **Test on Your Site**: Add the widget code and visit your website
3. **Check Analytics**: View chat statistics in admin panel

## Widget Configuration Options

| Attribute | Options | Description |
|-----------|---------|-------------|
| `data-notetaker-site-id` | Your domain | Links widget to your site |
| `data-notetaker-theme` | `light`, `dark` | Widget appearance |
| `data-notetaker-position` | `bottom-right`, `bottom-left`, `top-right`, `top-left` | Widget position |
| `data-notetaker-primary-color` | Any hex color | Override theme color |

## Advanced Setup

### Custom Colors
```html
<script 
    src="http://localhost/notetaker/public/widget/loader.js" 
    data-notetaker-site-id="mystore.com"
    data-notetaker-primary-color="#ff5722">
</script>
```

### Multiple Sites
Create separate sites in admin panel for different domains:
- `shop.mysite.com`
- `blog.mysite.com` 
- `support.mysite.com`

Each gets its own widget code with different `site-id`.

## Troubleshooting

**Widget not showing?**
- Check the script src URL is correct
- Verify site-id matches your domain in admin panel
- Check browser console for errors

**Colors not changing?**
- Save settings in admin panel first
- Clear browser cache
- Check widget code has correct site-id

**Analytics not working?**
- Ensure site is created in admin panel
- Check conversations are being logged
- Verify site ownership

## Production Deployment

1. **Change URLs**: Replace `localhost` with your server domain
2. **SSL Certificate**: Use HTTPS for production
3. **Database**: Use MySQL/PostgreSQL instead of SQLite
4. **Caching**: Enable Redis/Memcached for better performance

## Support

- **Admin Panel**: `http://localhost/notetaker/public/admin`
- **Demo**: `http://localhost/notetaker/public/demo.html`
- **Documentation**: This file

Your chatbot is now ready to engage with website visitors!
