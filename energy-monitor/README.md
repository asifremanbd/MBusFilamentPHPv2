# Energy Monitor

A comprehensive energy monitoring and management system built with Laravel and Filament, designed to track, analyze, and optimize energy consumption across various devices and locations.

## Features

### 📊 Real-time Monitoring
- Live energy consumption tracking
- Device-level monitoring
- Location-based energy analysis
- Historical data visualization

### 📈 Analytics & Reporting
- Detailed consumption reports
- Cost analysis and projections
- Energy efficiency metrics
- Customizable dashboards

### ⚡ Smart Management
- Automated alerts and notifications
- Energy usage optimization suggestions
- Peak usage identification
- Consumption pattern analysis

### 🔧 Administration
- User management with role-based access
- Device configuration and management
- System settings and preferences
- Audit logging and monitoring

## Technology Stack

- **Backend**: Laravel 10.x
- **Admin Panel**: Filament 3.x
- **Database**: MySQL 8.0
- **Cache**: Redis
- **Queue**: Redis
- **Frontend**: Livewire, Alpine.js
- **Styling**: Tailwind CSS
- **Containerization**: Docker

## Requirements

### Development
- PHP 8.2+
- Composer
- Node.js 18+
- NPM
- MySQL 8.0+
- Redis



## Quick Start

### Development Setup

1. **Clone the repository**
   ```bash
   git clone <repository-url>
   cd energy-monitor
   ```

2. **Install dependencies**
   ```bash
   composer install
   npm install
   ```

3. **Environment setup**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Database setup**
   ```bash
   php artisan migrate
   php artisan db:seed
   ```

5. **Build assets**
   ```bash
   npm run build
   ```

6. **Start development server**
   ```bash
   php artisan serve
   ```



## Configuration

### Environment Variables

Key configuration options:

```env
# Application
APP_NAME="Energy Monitor"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost

# Database
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=energy_monitor
DB_USERNAME=root
DB_PASSWORD=

# Cache & Session
CACHE_DRIVER=redis
SESSION_DRIVER=redis
QUEUE_CONNECTION=redis

# Redis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
```

### Database Configuration

The application includes optimized database configurations:
- Connection pooling
- Query optimization
- Slow query logging
- Performance monitoring

### Caching Strategy

- **Application Cache**: Redis-based caching for improved performance
- **Session Storage**: Redis for scalable session management
- **Query Cache**: Database query result caching
- **View Cache**: Compiled view caching for production

## Architecture

### Directory Structure

```
energy-monitor/
├── app/
│   ├── Console/Commands/     # Artisan commands
│   ├── Filament/            # Filament admin resources
│   ├── Http/                # Controllers and middleware
│   ├── Models/              # Eloquent models
│   ├── Providers/           # Service providers
│   └── Services/            # Business logic services
├── config/                  # Configuration files
├── database/
│   ├── migrations/          # Database migrations
│   ├── seeders/            # Database seeders
│   └── factories/          # Model factories
├── docker/                  # Docker configurations
├── resources/
│   ├── views/              # Blade templates
│   ├── js/                 # JavaScript assets
│   └── css/                # CSS assets
├── routes/                  # Route definitions
├── storage/                 # File storage
└── tests/                   # Test files
```

### Key Components

#### Models
- **User**: System users with role-based access
- **Device**: Energy monitoring devices
- **Location**: Physical locations for devices
- **EnergyReading**: Energy consumption data
- **Alert**: System notifications and alerts

#### Services
- **EnergyCalculationService**: Energy consumption calculations
- **AlertService**: Alert management and notifications
- **ReportService**: Report generation and analytics
- **DeviceService**: Device management and communication

#### Filament Resources
- **UserResource**: User management interface
- **DeviceResource**: Device configuration interface
- **LocationResource**: Location management interface
- **EnergyReadingResource**: Energy data interface
- **AlertResource**: Alert management interface

## API Documentation

The application provides RESTful APIs for:
- Energy data collection
- Device management
- Real-time monitoring
- Report generation

API documentation is available at `/api/documentation` when enabled.

## Security Features

### Authentication & Authorization
- Multi-factor authentication support
- Role-based access control (RBAC)
- Session management
- API token authentication

### Security Hardening
- CSRF protection
- XSS prevention
- SQL injection protection
- Rate limiting
- Security headers
- SSL/TLS encryption

### Data Protection
- Encrypted sensitive data
- Audit logging
- Data backup and recovery
- GDPR compliance features

## Performance Optimization

### Database Optimization
- Optimized indexes
- Query optimization
- Connection pooling
- Read/write splitting support

### Caching Strategy
- Multi-level caching
- Cache invalidation
- Background cache warming
- CDN integration ready

### Queue Management
- Background job processing
- Failed job handling
- Queue monitoring
- Horizontal scaling support

## Monitoring & Logging

### Application Monitoring
- Performance metrics
- Error tracking
- Health checks
- Resource usage monitoring

### Logging
- Structured logging
- Log rotation
- Error aggregation
- Audit trails

### Alerts
- System health alerts
- Performance threshold alerts
- Error rate monitoring
- Custom alert rules

## Testing

### Running Tests

```bash
# Run all tests
php artisan test

# Run specific test suite
php artisan test --testsuite=Feature
php artisan test --testsuite=Unit

# Run with coverage
php artisan test --coverage
```

### Test Types
- **Unit Tests**: Individual component testing
- **Feature Tests**: End-to-end functionality testing
- **Browser Tests**: UI and interaction testing
- **API Tests**: API endpoint testing

## Development

### Code Standards
- PSR-12 coding standards
- Laravel best practices
- Filament conventions
- Comprehensive documentation

### Development Tools
- Laravel Telescope (development)
- Laravel Debugbar (development)
- Xdebug support
- Code quality tools

### Contributing
1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Add tests for new functionality
5. Ensure all tests pass
6. Submit a pull request

## Deployment

### Docker Deployment
The application includes comprehensive Docker support:
- Development environment
- Service orchestration

### Scaling
- Horizontal scaling support
- Load balancer ready
- Database read replicas
- Queue worker scaling

## Maintenance

### Regular Tasks
- Database optimization
- Cache management
- Log rotation
- Security updates
- Performance monitoring

### Backup Strategy
- Automated daily backups
- Database dumps
- File system backups
- Backup verification
- Disaster recovery procedures

## Troubleshooting

### Common Issues

1. **Database Connection Issues**
   - Check database credentials
   - Verify database server status
   - Check network connectivity

2. **Cache Issues**
   - Clear application cache: `php artisan cache:clear`
   - Clear configuration cache: `php artisan config:clear`
   - Restart Redis service

3. **Queue Issues**
   - Restart queue workers: `php artisan queue:restart`
   - Check failed jobs: `php artisan queue:failed`
   - Monitor queue status

4. **Permission Issues**
   - Check storage permissions
   - Verify web server user
   - Set proper file ownership

### Debug Mode

For development debugging:
```bash
# Enable debug mode
APP_DEBUG=true

# Enable query logging
DB_LOG_QUERIES=true

# Enable Telescope
TELESCOPE_ENABLED=true
```

## License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

## Support

For support and questions:
- Check the documentation
- Review the troubleshooting guide
- Check existing issues
- Create a new issue if needed

## Changelog

See [CHANGELOG.md](CHANGELOG.md) for version history and updates.

---

**Energy Monitor** - Comprehensive energy monitoring and management solution.
