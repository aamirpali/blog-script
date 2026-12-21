<?php
/**
 * Plugin Name: Reading Progress
 * Description: Adds a thin progress bar at the top of the page while reading a post.
 * Version: 1.0
 * Author: Ameer Baksh
 */

add_action('head_end', static function (): void {
    echo '<style>#read-progress{position:fixed;top:0;left:0;height:3px;width:0;background:var(--accent);z-index:99;transition:width .1s linear}</style>' . "\n";
});

add_action('footer', static function (): void {
    echo '<script>(function(){var b=document.createElement("div");b.id="read-progress";document.body.appendChild(b);'
        . 'function u(){var h=document.documentElement,m=h.scrollHeight-h.clientHeight;b.style.width=(m>0?(h.scrollTop||document.body.scrollTop)/m*100:0)+"%";}'
        . 'addEventListener("scroll",u,{passive:true});u();})();</script>' . "\n";
});
