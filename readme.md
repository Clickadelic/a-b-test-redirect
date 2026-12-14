# AB Test Redirect Plugin

This is a repository, based on WordPress StackOverflow question:
https://wordpress.stackexchange.com/questions/434463/how-can-i-randomly-send-50-of-visitors-from-a-wordpress-page-to-a-different-url

## Functionality
Here is what each part does.

When a visitor opens a page, WordPress calls maybe_redirect(), and that function uses the others.

**init()**
This runs once when the plugin loads. It tells WordPress to call maybe_redirect() just before it renders a page (the template_redirect hook). Without it, nothing would run.

**maybe_redirect()**
This is the main function. It does these steps in order:

It asks **should_skip()** whether this visitor should be left alone. If yes, it stops and the normal site loads.

It works out the subdomain address with **target_url()**. If the visitor is already on that subdomain, it stops, so there are no redirect loops.
It reads the visitor's abtr_variant cookie.

If the cookie is missing or invalid, this is a new visitor. It calls **roll()** to pick a or b and saves the result in a cookie for 30 days.

If the cookie is valid, it reuses the stored result.

If the result is b, it redirects the visitor to the subdomain with the same path. If the result is a, it does nothing and the normal site loads.

**roll()**
This picks a random 0 or 1. 0 gives a and 1 gives b, which is the 50/50 split.

**target_url()**
This builds the address visitors in group b are sent to. By default it is b. plus your domain. You can override it with the abtr_target_url filter.

**should_skip()**
This returns true for requests that shouldn't be part of the test. These are logged-in users, admin pages, AJAX, REST and cron requests, feeds, robots.txt, previews, and anything that isn't a GET request. You can add your own rules with the abtr_skip filter.

Example visitor flow

First visit: no cookie, so roll() runs.

If it returns b, the visitor is redirected to b.yourdomain.com/page.
If it returns a, they see the normal page.

Next visits: the cookie already holds the result, so they get the same outcome every time.

I have added a filter hook, which you add to your theme's functions.php (so you don't have to mess around in the plugin code).

## How to set the redirect subdomain

This plugin uses a filter in order to avoid setting the redirect url in the plugin code.

<?php

add_filter('abtr_target_url', fn() => 'https://test.example.com');
