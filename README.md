# Football Data - WordPress Plugin

Display live football matches, team information, league standings, and top scorers on your WordPress site using the Football Data API.

## Description

**Football Data** is a powerful WordPress plugin that integrates with the [Football Data API](https://www.football-data.org/) to bring real-time football information to your website. With an intuitive Gutenberg block, you can easily display:

- **Live & Scheduled Matches** - Show match fixtures with scores, teams, and status
- **Team Information** - Display team details, venues, and websites
- **League Standings** - Present complete league tables with positions and statistics
- **Top Scorers** - Showcase leading goal scorers with detailed statistics

### Features

✅ **Gutenberg Block** - Native WordPress block editor integration
✅ **Multiple Display Types** - Matches, Teams, Standings, and Top Scorers
✅ **9 Major Leagues** - Premier League, La Liga, Bundesliga, Serie A, and more
✅ **3 Style Presets** - Classic, Modern, and Compact designs
✅ **Full Customization** - Custom colors and CSS for complete control
✅ **Smart Caching** - Automatic caching with configurable refresh intervals
✅ **Responsive Design** - Mobile-first approach for all screen sizes
✅ **API Management** - Built-in API key validation and rate limit handling
✅ **Translation Ready** - Full internationalization support with .pot file
✅ **Performance Optimized** - Efficient caching and lazy-loaded images

## Requirements

- **WordPress:** 6.4 or higher
- **PHP:** 8.0 or higher
- **Football Data API Key:** Free tier available at [football-data.org](https://www.football-data.org/client/register)

## Installation

### Via WordPress Admin (Recommended)

1. Download the plugin ZIP file
2. Go to **WordPress Admin → Plugins → Add New**
3. Click **Upload Plugin** and select the ZIP file
4. Click **Install Now** and then **Activate**

### Via FTP

1. Download and extract the plugin ZIP file
2. Upload the `football-data` folder to `/wp-content/plugins/`
3. Go to **WordPress Admin → Plugins**
4. Activate **Football Data** plugin

### Via WP-CLI

```bash
wp plugin install football-data.zip --activate
```

## Configuration

### 1. Get Your API Key

1. Register for a free account at [football-data.org/client/register](https://www.football-data.org/client/register)
2. Verify your email address
3. Copy your API key from the dashboard

### 2. Configure Plugin Settings

1. Go to **WordPress Admin → Settings → Football Data**
2. Paste your API key in the **API Key** field
3. Click **Test Connection** to verify the key works
4. Click **Save Settings**

### 3. Add the Block to a Page

1. Create or edit a page/post
2. Click the **+** button to add a block
3. Search for **"Football Data"**
4. Insert the block
5. Configure block settings in the right sidebar:
   - **Display Type:** Choose Matches, Teams, Standings, or Top Scorers
   - **Competition:** Select a league (e.g., Premier League)
   - **Style Preset:** Choose Classic, Modern, or Compact
   - **Auto-Refresh:** Set cache refresh interval (optional)

## Block Settings

### Content Settings

- **Display Type**
  - Matches: Show match fixtures and results
  - Teams: Display team information
  - Standings: Show league table
  - Top Scorers: List leading goal scorers

- **Competition**
  - Premier League (England)
  - La Liga (Spain)
  - Bundesliga (Germany)
  - Serie A (Italy)
  - Ligue 1 (France)
  - UEFA Champions League
  - Eredivisie (Netherlands)
  - Primeira Liga (Portugal)
  - Championship (England)

- **Date Filters** (Matches only)
  - Show only upcoming matches (checkbox filter)
  - Filter by date range (from/to)
  - Quick filter button for future matches

### Style Settings

- **Style Presets**
  - **Classic:** Traditional table with borders
  - **Modern:** Clean design with gradients and shadows
  - **Compact:** Dense layout optimized for mobile

- **Custom Colors**
  - Header Background
  - Header Text
  - Row Background
  - Alternate Row Background
  - Border Color
  - Text Color
  - Pagination Button Background
  - Active Pagination Button Background

- **Typography & Spacing**
  - Header Text Size (8-24px)
  - Body Text Size (10-20px)
  - Cell Padding (4-24px)
  - Border Radius (0-200px)

### Advanced Settings

- **Auto-Refresh Interval**
  - None (without cache, default)
  - Every Hour
  - Every 12 Hours
  - Daily

- **Items Per Page:** Maximum number of items to display (10-100)

- **Custom CSS:** Add your own CSS styles for advanced customization

## API Information

### Free Tier Limits

- **Rate Limit:** 10 requests per minute
- **Competitions:** 12 leagues available
- **Features:** Basic fixtures, results, and standings
- **Data Delay:** Scores and schedules may be delayed

### Caching

The plugin automatically caches API responses to minimize requests and improve performance:

- **Default Without Cache** - None
- **Configurable per Block:** Set auto-refresh intervals per block
- **Manual Cache Clear:** Available in Settings → Football Data
- **Cache Statistics:** View cached entries and size in admin panel

## Troubleshooting

### API Connection Failed

**Error:** "Invalid API key"
- **Solution:** Verify your API key is correct in Settings → Football Data
- Click **Test Connection** to validate

**Error:** "Rate limit exceeded"
- **Solution:** You've made more than 10 requests per minute
- Wait 60 seconds and try again
- Consider enabling caching with longer intervals

### No Data Displayed

1. Check that your API key is configured correctly
2. Verify the selected competition is available on your API plan
3. Clear cache: Settings → Football Data → Clear All Cache
4. Check WordPress debug log for detailed error messages

### Block Not Showing in Editor

1. Clear WordPress and browser cache
2. Verify plugin is activated
3. Check for JavaScript errors in browser console
4. Try re-saving permalinks: Settings → Permalinks → Save Changes

### Styling Issues

1. Check for theme CSS conflicts
2. Try a different style preset
3. Add custom CSS in block advanced settings
4. Inspect element with browser DevTools

## Frequently Asked Questions

**Q: Is this plugin free?**
A: Yes, the plugin is free. You need a free API key from football-data.org.

**Q: What leagues are available?**
A: The free tier includes 12 major leagues including Premier League, La Liga, Bundesliga, Serie A, Champions League, and more.

**Q: Can I display multiple blocks on one page?**
A: Yes! Add as many blocks as you need, each with independent settings.

**Q: Will this slow down my website?**
A: No. The plugin uses smart caching to minimize API requests and optimize performance.

**Q: Can I translate the plugin?**
A: Yes! The plugin is fully translation-ready with a .pot file included in `/languages/`.

**Q: Can I customize the appearance?**
A: Absolutely! Use the 3 built-in style presets, custom colors, or add your own CSS.

**Q: What happens if the API is down?**
A: The plugin will display cached data if available, or show a user-friendly error message.

**Q: Can I export the data?**
A: Currently, export is not supported. The plugin focuses on live display.

## Development

### Build from Source

```bash
# Install dependencies
npm install

# Development build with watch
npm run start

# Production build
npm run build

# Lint JavaScript
npm run lint:js

# Lint CSS
npm run lint:css
```

### File Structure

```
football-data/
├── assets/
│   ├── css/          # Frontend and admin styles
│   ├── js/           # Frontend and admin scripts
│   └── images/       # Plugin images
├── includes/
│   ├── admin/        # Admin settings classes
│   ├── blocks/       # Gutenberg block files
│   ├── class-plugin-core.php
│   ├── class-api-client.php
│   └── class-cache-manager.php
├── languages/        # Translation files
├── templates/        # PHP templates for tables
├── football-data.php # Main plugin file
└── README.md
```

## Changelog

### 1.0.0 - 2025-10-03

#### Added
- Initial release

## Credits

### Third-Party Services

- **Football Data API** - [football-data.org](https://www.football-data.org/)
- API provides all football data including matches, teams, standings, and player statistics

### Libraries

- **WordPress Core** - [wordpress.org](https://wordpress.org/)
- **Gutenberg** - WordPress block editor
- **@wordpress/scripts** - Build tools and configuration

## License

This plugin is licensed under the GNU General Public License v2 or later.

```
Copyright (C) 2025

This program is free software; you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation; either version 2 of the License, or
(at your option) any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
GNU General Public License for more details.

You should have received a copy of the GNU General Public License along
with this program; if not, write to the Free Software Foundation, Inc.,
51 Franklin Street, Fifth Floor, Boston, MA 02110-1301 USA.
```

## Author

**Oleg Medinskiy**

---

**Made with ❤️ for WordPress and Football fans**
