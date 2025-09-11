<?php

include __DIR__ . "/adminer.php";

/**
 * Get the list of available themes by reading the CSS files in ./css directory.
 * Caches the result in a static variable to avoid repeated filesystem I/O.
 *
 * @return array List of theme names (filenames without .css extension)
 */
function get_theme_list()
{
    static $themes = null;

    if ($themes === null) {
        $themes = [];
        foreach (glob(__DIR__ . "/css/*.css") as $file) {
            $themes[] = pathinfo($file, PATHINFO_FILENAME);
        }

        // Fallback to a default theme if no themes found
        if (empty($themes)) {
            $themes = ["default-orange"];
        }
    }

    return $themes;
}

/**
 * Get the list of plugin instances.
 * Cache the loaded plugins in a static variable to avoid multiple file loads.
 *
 * @return array List of plugin objects except the theme plugin (which is dynamic)
 */
function get_plugins()
{
    static $plugins = null;

    if ($plugins === null) {
        include_once __DIR__ . "/plugins/plugin.php";

        foreach (glob(__DIR__ . "/plugins/*.php") as $filename) {
            include_once $filename;
        }

        $plugins = [
            new AdminerCollations(),
            new AdminerJsonPreview(),
            // new AdminerLoginServers(),
            new AdminerSimpleMenu(),
            // AdminerTheme added dynamically in adminer_object()
        ];
    }

    return $plugins;
}

function adminer_object()
{
    $plugins = get_plugins();
    $themes = get_theme_list();
    $count = count($themes);

    // Return plugins only if there is one or no theme available
    if ($count <= 1) {
        return new AdminerPlugin($plugins);
    }

    // Persist last selected theme index within the same runtime
    static $last = null;

    $interval = 86400;  // Time interval in seconds for stable results
    $now = time();
    $slot = intdiv($now, $interval);

    // Generate hash based on current time slot to get a stable pseudo-random number
    $hash = md5((string)$slot);
    $num = hexdec(substr($hash, 0, 8));

    // Map number to a valid theme index
    $index = $num % $count;

    // Avoid switching to an adjacent theme to reduce similarity
    if ($last !== null) {
        $dist = abs($index - $last);
        if ($dist === 1 || $dist === $count - 1) {
            $index = ($index + 2) % $count;
        }
    }

    $last = $index;
    $theme = $themes[$index];

    // Create the theme plugin with the selected theme
    $themePlugin = new AdminerTheme(
        $theme,
        [
            "localhost" => "dark-theme-amazon",
            "127.0.0.1" => "dark-theme-amazon",
        ]
    );

    // Merge cached plugins with theme plugin and return
    return new AdminerPlugin(array_merge($plugins, [$themePlugin]));
}
