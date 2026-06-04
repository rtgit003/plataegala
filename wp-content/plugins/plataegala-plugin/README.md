# Plataegala Plugin

A WordPress plugin with a clean, organized structure.

## Description

This plugin provides additional functionality to Plataegala theme.

## Installation

1. Upload the `plataegala-plugin` folder to the `/wp-content/plugins/` directory
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Configure the plugin settings as needed

## File Structure

```
plataegala-plugin/
├── admin/
│   ├── css/
│   │   └── admin.css
│   ├── js/
│   │   └── admin.js
│   └── class-admin.php
├── includes/
│   ├── class-activator.php
│   ├── class-deactivator.php
│   ├── class-loader.php
│   └── class-my-plugin.php
├── public/
│   ├── css/
│   │   └── public.css
│   ├── js/
│   │   └── public.js
│   └── class-public.php
├── index.php
├── plataegala-plugin.php
└── README.md
```

## Development

- Main plugin file: `plataegala-plugin.php`
- Core plugin class: `includes/class-plataegala-plugin.php`
- Admin functionality: `admin/class-admin.php`
- Public functionality: `public/class-public.php`

## Changelog

### 1.0.0
* Initial release

## License

GPL v2 or later