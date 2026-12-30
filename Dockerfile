^# PHP 8.2 ከApache ጋር
FROM php:8.2-apache

# ለSupabase REST API (cURL) የሚያስፈልጉ ፓኬጆች እና extensionዎች
RUN apt-get update && apt-get install -y --no-install-recommends \
    libcurl4-openssl-dev \
    && rm -rf /var/lib/apt/lists/*

# mod_rewrite (ለSEO / clean URLs) አንቃ
RUN a2enmod rewrite

# የፕሮጀክቱን ፋይሎች ወደ Apache web root ገልብጥ
COPY . /var/www/html/

# ለRender/Railway የሚሆን ተለዋዋጭ PORT (ነባሪ 8080)
ENV PORT=8080
RUN sed -i 's/Listen 80/Listen ${PORT}/g' /etc/apache2/ports.conf \
    && sed -i 's/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/g' /etc/apache2/sites-available/000-default.conf

EXPOSE 8080

# የፋይል ፍቃዶችን አስተካክል
RUN chown -R www-data:www-data /var/www/html

CMD ["apache2-foreground"]

