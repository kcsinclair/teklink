# Apache2 Vhost
For Apache 2, the following works in your Virtual Host, this defines both /l and /link, I like the shorter one.  Also assumes you cloned the repo into /opt, don't forget to sort out your permissions.

```
    # tek42-link URL shortener
    Alias /l /opt/default.domain/teklink
    Alias /link /opt/default.domain/teklink

    # Rewrite /link/<code> to link.php?code=<code>
    RewriteEngine On
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteRule ^/l/([a-zA-Z0-9_-]+)$ /link/link.php?code=$1 [PT,QSA]
    RewriteRule ^/link/([a-zA-Z0-9_-]+)$ /link/link.php?code=$1 [PT,QSA]

    <Directory "/opt/default.domain/teklink">
        Options FollowSymLinks
        AllowOverride None
        Require all granted

        <FilesMatch "\.(json|log|md|sh)$">
            Require all denied
        </FilesMatch>
    </Directory>
```
