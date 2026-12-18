FROM wordpress:php8.3-apache

# Route PHP mail() to Mailpit so no real email ever leaves the local site
RUN apt-get update && apt-get install -y --no-install-recommends msmtp \
    && rm -rf /var/lib/apt/lists/* \
    && printf "account default\nhost mailpit\nport 1025\nfrom wordpress@fellowshiplife.localhost\n" > /etc/msmtprc
