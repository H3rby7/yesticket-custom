ARG VERSION_WP=7.2.0
ARG VERSION_PHP=8.5
# VERSION_WP and VERSION_PHP must result in an existing docker image
# See: https://hub.docker.com/_/wordpress/
FROM wordpress:$VERSION_WP-php$VERSION_PHP

# Redefine build arg, so it is available - see: https://docs.docker.com/reference/dockerfile#understand-how-arg-and-from-interact
ARG VERSION_WP

RUN apt-get update && \
apt-get install -y mariadb-client wget curl subversion

ARG COMPOSER_SHA=90f35aa45f85606906b777a9a1549c92aa93f007
RUN wget https://raw.githubusercontent.com/composer/getcomposer.org/$COMPOSER_SHA/web/installer -O - -q | php -- --quiet
RUN mv composer.phar /usr/local/bin/composer

# START PHPUNIT Setup
ARG VERSION_PHP_UNIT=12
RUN wget https://phar.phpunit.de/phpunit-$VERSION_PHP_UNIT.phar -O phpunit.phar
RUN chmod +x phpunit.phar && \
    mv phpunit.phar /usr/local/bin/phpunit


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
    
COPY yesticket/composer.* .
RUN composer config --global vendor-dir /tmp/vendor && \
    composer update -n -W

# START Test-Lib Setup
RUN mkdir -p /tmp/wordpress-test-library
RUN NO_TRAILING_ZERO=$(echo -n $VERSION_WP | sed -E 's/(.*)(\.0)$/\1/') && \
    svn co --quiet https://develop.svn.wordpress.org/tags/$NO_TRAILING_ZERO/tests/phpunit/includes/ /tmp/wordpress-test-library/includes && \
    svn co --quiet https://develop.svn.wordpress.org/tags/$NO_TRAILING_ZERO/tests/phpunit/data/ /tmp/wordpress-test-library/data

ENTRYPOINT []

CMD /bin/true