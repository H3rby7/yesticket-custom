# START PHPUNIT Setup
ARG VERSION_PHP=8.3
ARG VERSION_PHP_UNIT=9
# https://hub.docker.com/r/wordpressdevelop/phpunit/tags
FROM wordpressdevelop/phpunit:$VERSION_PHP_UNIT-php-$VERSION_PHP-fpm

# For MacOS-X SED set to '-i .bak'
ARG SED_OPTION=-i
RUN apt-get update && \
    apt-get install -y mariadb-client wget curl subversion

ARG VERSION_XDEBUG=3.5.3
RUN wget https://xdebug.org/files/xdebug-$VERSION_XDEBUG.tgz && \
    tar -xzf xdebug-$VERSION_XDEBUG.tgz && \
    cd xdebug-$VERSION_XDEBUG && \
    phpize && \
    ./configure --enable-xdebug && \
    make && \
    make install && \
    cd .. && \
    echo zend_extension=xdebug > /usr/local/etc/php/conf.d/99-xdebug.ini
# END PHPUNIT Setup
# START Test-Lib Setup
COPY yesticket/composer.* .
RUN composer config --global vendor-dir /tmp/vendor && \
    composer update -n
RUN mkdir -p /tmp/wordpress-tests-lib

ARG VERSION_WP=7.2
RUN svn co --quiet https://develop.svn.wordpress.org/tags/$VERSION_WP/tests/phpunit/includes/ /tmp/wordpress-tests-lib/includes && \
    svn co --quiet https://develop.svn.wordpress.org/tags/$VERSION_WP/tests/phpunit/data/ /tmp/wordpress-tests-lib/data

ENTRYPOINT []

CMD /bin/true