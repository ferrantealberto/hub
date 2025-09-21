# WAPower SaaS - WordPress WhatsApp Business API Plugin

[![Version](https://img.shields.io/badge/version-1.0.0-blue.svg)](https://github.com/your-repo/wapower-saas)
[![WordPress](https://img.shields.io/badge/WordPress-5.0%2B-blue.svg)](https://wordpress.org/)
[![PHP](https://img.shields.io/badge/PHP-7.4%2B-purple.svg)](https://php.net/)
[![License](https://img.shields.io/badge/license-GPL--2.0-green.svg)](LICENSE)

**WAPower SaaS** is a comprehensive WordPress plugin that provides a unified Software-as-a-Service solution for managing WhatsApp Business API communications. It merges the functionality of four existing WhatsApp-related plugins into a single, scalable, multi-tenant platform.

## 🚀 Features

### Core SaaS Features
- **Multi-Tenant Architecture**: Completely isolated tenant environments with secure data separation
- **Subscription Plan Management**: Flexible pricing plans with feature-based restrictions
- **Centralized Administration**: Comprehensive admin dashboard for managing tenants, plans, and system settings
- **Usage Analytics**: Real-time tracking and reporting of API usage, costs, and performance metrics
- **Tenant Dashboard**: Unified interface for each tenant with auto-responder and QR code builder functionality

### WhatsApp Integration
- **WhatsApp Business API**: Full integration with WhatsApp Business API for message sending and receiving
- **Auto-Responder System**: Intelligent automated responses with keyword triggers and scheduling
- **QR Code Builder**: Dynamic QR form generation for collecting customer information
- **Conversation Management**: Track and manage customer conversations across all tenants
- **Media Support**: Send and receive images, documents, audio, and video files

### Advanced Security
- **Webhook Security**: HMAC signature verification and IP whitelisting
- **Rate Limiting**: Configurable API rate limiting to prevent abuse
- **Nonce Protection**: WordPress nonce security throughout the interface
- **Data Isolation**: Complete tenant data separation with secure database design
- **Permission Management**: Role-based access control with capability checks

### Modern UI/UX
- **Responsive Design**: Mobile-first responsive interface based on wa-dashboard-final-FUNZIONANTE
- **Interactive Dashboards**: Real-time statistics with charts and performance metrics
- **AJAX Operations**: Smooth, non-blocking user interactions
- **Dark/Light Themes**: Automatic theme switching based on user preferences
- **Modern CSS Grid**: Advanced layout system with CSS custom properties

## 📋 Requirements

- **WordPress**: 5.0 or higher
- **PHP**: 7.4 or higher (8.0+ recommended)
- **MySQL**: 5.7 or higher / MariaDB 10.2 or higher
- **WhatsApp Business API**: Valid Business API account with webhook access
- **SSL Certificate**: Required for webhook security

## 🔧 Installation

### Automatic Installation (Recommended)

1. **Download the Plugin**
   ```bash
   cd /path/to/wordpress/wp-content/plugins/
   git clone https://github.com/your-repo/wapower-saas.git
   ```

2. **Activate the Plugin**
   - Go to WordPress Admin → Plugins
   - Find "WAPower SaaS" and click "Activate"
   - The plugin will automatically create necessary database tables

3. **Initial Configuration**
   - Navigate to WAPower → Settings
   - Configure your WhatsApp Business API credentials
   - Set up webhook endpoints and security settings

### Manual Installation

1. **Upload Plugin Files**
   - Upload the `wapower-saas` folder to `/wp-content/plugins/`
   - Ensure all files have proper permissions (644 for files, 755 for directories)

2. **Database Setup** (if automatic installation fails)
   ```php
   // The plugin automatically creates these tables:
   // - wp_wapower_tenants
   // - wp_wapower_plans  
   // - wp_wapower_usage_stats
   // - wp_wapower_conversations
   // - wp_wapower_user_sessions
   // - wp_wapower_forms
   // - wp_wapower_qr_logs
   ```

## ⚙️ Configuration

### 1. WhatsApp Business API Setup

Navigate to **WAPower → Settings → API Configuration**:

```php
// Required API Settings
$api_config = [
    'base_url' => 'https://your-whatsapp-api-endpoint.com',
    'api_token' => 'your-api-token',
    'webhook_secret' => 'your-webhook-secret',
    'phone_number_id' => 'your-phone-number-id'
];
```

### 2. Webhook Configuration

**Webhook URL**: `https://yoursite.com/wp-json/wapower/v1/webhook`

Configure in your WhatsApp Business API dashboard:
- **Callback URL**: The webhook URL above
- **Verify Token**: Set in WAPower Settings
- **Webhook Events**: messages, message_status, contacts

### 3. Default Plans Setup

The plugin creates default subscription plans:

| Plan | Price | Messages/Month | Features |
|------|-------|----------------|----------|
| Free | €0 | 100 | Basic auto-responder |
| Starter | €19/month | 1,000 | QR Builder, Analytics |
| Pro | €49/month | 5,000 | Advanced triggers, Priority support |
| Enterprise | €99/month | Unlimited | Custom integrations, White-label |

### 4. Security Settings

**Navigate to WAPower → Settings → Security**:

- **IP Whitelist**: Configure allowed IP addresses for webhook calls
- **Rate Limiting**: Set API rate limits per tenant
- **Webhook Security**: Enable HMAC verification
- **Session Management**: Configure user session timeouts

## 🏢 Multi-Tenant Usage

### For Administrators

#### Creating Tenants
```php
// Via Admin Dashboard
1. Go to WAPower → Tenants
2. Click "Add New Tenant"
3. Fill in tenant details:
   - Name: Company Name
   - Slug: company-name (unique)
   - Plan: Select subscription plan
   - User: Link to WordPress user (optional)
```

#### Managing Plans
```php
// Creating Custom Plans
1. Go to WAPower → Plans
2. Configure limits and features:
   - Messages per month
   - QR codes per month  
   - Auto-responder rules
   - API access level
```

### For Tenants

#### Accessing Tenant Dashboard
- **URL**: `https://yoursite.com/wapower/tenant/dashboard`
- **Login**: Use assigned WordPress user credentials
- **Features**: Auto-responder, QR Builder, Analytics, Settings

#### Setting Up Auto-Responder
```javascript
// Example trigger configuration
{
  "triggers": [
    {
      "type": "keyword",
      "value": "hello",
      "response": "Welcome! How can I help you today?",
      "active": true
    },
    {
      "type": "time_based", 
      "schedule": "business_hours",
      "response": "Thanks for contacting us during business hours!",
      "active": true
    }
  ]
}
```

#### Creating QR Forms
1. Navigate to **QR Builder** in tenant dashboard
2. Design form with drag-and-drop interface
3. Configure form fields and validation
4. Generate QR code and short URL
5. Share with customers

## 🔗 Shortcodes

### Public Dashboard Shortcode
```php
// Display public tenant dashboard
[wapower_dashboard tenant="company-slug" theme="light"]

// With custom styling
[wapower_dashboard tenant="company-slug" theme="dark" style="minimal"]
```

### QR Form Shortcode
```php
// Embed QR form in posts/pages
[wapower_qr_form form_id="123" tenant="company-slug"]

// Standalone QR form page
[wapower_qr_form form_id="123" tenant="company-slug" standalone="true"]
```

## 🎨 Customization

### CSS Customization

The plugin uses CSS custom properties for easy theming:

```css
:root {
  --wapower-primary: #007cba;
  --wapower-secondary: #50575e;
  --wapower-success: #00a32a;
  --wapower-warning: #dba617;
  --wapower-error: #d63638;
  --wapower-background: #f0f0f1;
  --wapower-surface: #ffffff;
  --wapower-border: #c3c4c7;
}

/* Dark theme overrides */
[data-theme="dark"] {
  --wapower-background: #1e1e1e;
  --wapower-surface: #2d2d2d;
  --wapower-border: #3c3c3c;
}
```

### Custom Templates

Override plugin templates by copying them to your theme:

```php
// Theme template hierarchy
/wp-content/themes/your-theme/
├── wapower/
│   ├── admin/
│   │   ├── dashboard.php
│   │   └── tenants.php
│   ├── tenant/
│   │   ├── dashboard.php
│   │   └── responder.php
│   └── public/
│       ├── dashboard.php
│       └── qr-form.php
```

### Custom Hooks and Filters

```php
// Modify tenant creation
add_filter('wapower_create_tenant_data', function($data, $tenant_id) {
    $data['custom_field'] = 'custom_value';
    return $data;
}, 10, 2);

// Customize auto-responder behavior
add_action('wapower_before_auto_response', function($message, $tenant_id) {
    // Custom logic before sending auto-response
}, 10, 2);

// Modify QR form processing
add_filter('wapower_qr_form_submission', function($data, $form_id) {
    // Process form data before WhatsApp sending
    return $data;
}, 10, 2);
```

## 📊 Analytics and Reporting

### Built-in Analytics
- **Message Statistics**: Sent/received counts, delivery rates
- **Usage Tracking**: API calls, plan limit consumption  
- **Cost Analysis**: Per-tenant and system-wide cost tracking
- **Performance Metrics**: Response times, error rates
- **Conversion Tracking**: QR form submissions to WhatsApp conversations

### Export Capabilities
```php
// Available export formats
- CSV reports for accounting/billing
- JSON data exports for external integrations
- PDF summary reports for clients
- Real-time API for dashboard integration
```

## 🛠️ Development

### Database Schema

The plugin creates 7 core tables with proper relationships:

```sql
-- Core Tables Structure
CREATE TABLE wp_wapower_tenants (
    id int(11) AUTO_INCREMENT PRIMARY KEY,
    name varchar(255) NOT NULL,
    slug varchar(100) UNIQUE NOT NULL,
    user_id int(11) NULL,
    plan_id int(11) NOT NULL DEFAULT 1,
    api_url varchar(500) DEFAULT '',
    api_token varchar(500) DEFAULT '',
    webhook_secret varchar(100) DEFAULT '',
    status enum('active','suspended','inactive') DEFAULT 'active',
    settings longtext DEFAULT '{}',
    usage_limits longtext DEFAULT '{}',
    created_at datetime DEFAULT CURRENT_TIMESTAMP,
    updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Additional indexes and foreign keys are automatically created
```

### API Endpoints

```php
// REST API Endpoints
GET    /wp-json/wapower/v1/tenants
POST   /wp-json/wapower/v1/tenants
PUT    /wp-json/wapower/v1/tenants/{id}
DELETE /wp-json/wapower/v1/tenants/{id}

POST   /wp-json/wapower/v1/webhook         // WhatsApp webhook
GET    /wp-json/wapower/v1/stats/{tenant}  // Analytics data
POST   /wp-json/wapower/v1/qr-submit      // QR form submissions
```

### Testing

Run the included test suite:

```bash
# PHP Syntax Testing
php /path/to/wapower-saas/test_plugin.php

# Database Schema Testing  
php /path/to/wapower-saas/test_database.php

# Template and Assets Testing
php /path/to/wapower-saas/test_templates.php

# API and Webhook Testing
php /path/to/wapower-saas/test_api_webhook.php
```

## 🔒 Security Considerations

### Data Protection
- All tenant data is completely isolated using database-level separation
- Sensitive API tokens are encrypted before storage
- User sessions are securely managed with configurable timeouts
- All user inputs are sanitized and validated

### API Security  
- HMAC signature verification for all webhook calls
- Rate limiting prevents API abuse and DDoS attacks
- IP whitelisting for enhanced webhook security
- Nonce verification for all AJAX operations

### WordPress Security
- Follows WordPress coding standards and security best practices
- Capability-based permission system
- SQL injection prevention with prepared statements
- XSS protection with proper output escaping

## 📝 Changelog

### Version 1.0.0 (Current)
- ✅ Initial release with full multi-tenant SaaS functionality
- ✅ WhatsApp Business API integration
- ✅ Auto-responder system with intelligent triggers
- ✅ QR code builder with form generation
- ✅ Comprehensive admin and tenant dashboards
- ✅ Modern responsive UI with dark/light themes
- ✅ Complete security implementation
- ✅ Usage analytics and reporting
- ✅ Shortcode support for public integration

### Planned Features (v1.1.0)
- 🔄 Advanced conversation management
- 🔄 Bulk message broadcasting
- 🔄 Integration with popular CRM systems
- 🔄 Advanced analytics with custom date ranges
- 🔄 White-label customization options
- 🔄 Multi-language support

## 🆘 Support

### Documentation
- **Plugin Documentation**: Available in WordPress admin under WAPower → Help
- **API Reference**: Complete API documentation with examples
- **Video Tutorials**: Step-by-step setup and usage guides

### Getting Help
- **GitHub Issues**: [Report bugs and feature requests](https://github.com/your-repo/wapower-saas/issues)
- **Support Forum**: [Community support](https://wordpress.org/support/plugin/wapower-saas)
- **Premium Support**: Available for Enterprise plan subscribers

### Common Issues

#### Webhook Not Working
```php
// Check webhook URL accessibility
curl -X POST https://yoursite.com/wp-json/wapower/v1/webhook \
     -H "Content-Type: application/json" \
     -d '{"test": "webhook"}'

// Verify SSL certificate
openssl s_client -connect yoursite.com:443 -servername yoursite.com
```

#### API Connection Issues
```php
// Test API connectivity
wp_remote_get('https://your-whatsapp-api-endpoint.com/health', [
    'headers' => [
        'Authorization' => 'Bearer your-api-token'
    ]
]);
```

## 📄 License

This plugin is licensed under the GNU General Public License v2.0 or later.

```
WAPower SaaS - WordPress WhatsApp Business API Plugin
Copyright (C) 2024 Alby - WebLab Factory

This program is free software; you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation; either version 2 of the License, or
(at your option) any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
GNU General Public License for more details.
```

## 🤝 Contributing

We welcome contributions! Please see our [Contributing Guidelines](CONTRIBUTING.md) for details.

### Development Setup
```bash
# Clone the repository
git clone https://github.com/your-repo/wapower-saas.git

# Install development dependencies
composer install --dev
npm install

# Run tests
./vendor/bin/phpunit
npm run test

# Build assets
npm run build
```

## 👥 Authors

- **Alby** - *Lead Developer* - [WebLab Factory](https://weblabfactory.com)
- **Contributors** - See [CONTRIBUTORS.md](CONTRIBUTORS.md)

## 🙏 Acknowledgments

- WordPress community for excellent documentation and support
- WhatsApp Business API team for comprehensive API documentation
- All beta testers and early adopters who provided valuable feedback
- Open source contributors who made this project possible

---

**Made with ❤️ by WebLab Factory**

For more information, visit [https://weblabfactory.com/wapower-saas](https://weblabfactory.com/wapower-saas)