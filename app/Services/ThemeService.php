<?php

namespace App\Services;

class ThemeService
{
    /**
     * @var array<string, array{light: array<string, string>, dark: array<string, string>}>
     */
    protected static array $baseColors = [
        'xlocal' => [
            'light' => [
                '--background' => '0 0% 100%',
                '--foreground' => '240 5.3% 15%',
                '--card' => '0 0% 100%',
                '--card-foreground' => '240 5.3% 15%',
                '--popover' => '0 0% 100%',
                '--popover-foreground' => '240 5.3% 15%',
                '--muted' => '0 0% 96.1%',
                '--muted-foreground' => '0 0% 45.1%',
                '--accent' => '0 0% 96.1%',
                '--accent-foreground' => '240 5.3% 15%',
                '--border' => '0 0% 92.8%',
                '--input' => '0 0% 89.8%',
                '--ring' => '240 5.3% 15%',
                '--sidebar-background' => '0 0% 98%',
                '--sidebar-foreground' => '240 5.3% 26.1%',
                '--sidebar-primary' => '240 5.3% 15%',
                '--sidebar-primary-foreground' => '0 0% 98%',
                '--sidebar-accent' => '0 0% 94%',
                '--sidebar-accent-foreground' => '0 0% 30%',
                '--sidebar-border' => '0 0% 91%',
                '--sidebar-ring' => '217.2 91.2% 59.8%',
                '--sidebar' => '0 0% 98%',
            ],
            'dark' => [
                '--background' => '0 0% 3.9%',
                '--foreground' => '0 0% 98%',
                '--card' => '0 0% 3.9%',
                '--card-foreground' => '0 0% 98%',
                '--popover' => '0 0% 3.9%',
                '--popover-foreground' => '0 0% 98%',
                '--muted' => '0 0% 16.08%',
                '--muted-foreground' => '0 0% 63.9%',
                '--accent' => '0 0% 14.9%',
                '--accent-foreground' => '0 0% 98%',
                '--border' => '0 0% 14.9%',
                '--input' => '0 0% 14.9%',
                '--ring' => '0 0% 83.1%',
                '--sidebar-background' => '0 0% 7%',
                '--sidebar-foreground' => '0 0% 95.9%',
                '--sidebar-primary' => '360 100% 100%',
                '--sidebar-primary-foreground' => '0 0% 100%',
                '--sidebar-accent' => '0 0% 15.9%',
                '--sidebar-accent-foreground' => '240 4.8% 95.9%',
                '--sidebar-border' => '0 0% 15.9%',
                '--sidebar-ring' => '217.2 91.2% 59.8%',
                '--sidebar' => '240 5.9% 10%',
            ],
        ],
        'zinc' => [
            'light' => [
                '--background' => '0 0% 100%',
                '--foreground' => '240 5.9% 14%',
                '--card' => '0 0% 100%',
                '--card-foreground' => '240 5.9% 14%',
                '--popover' => '0 0% 100%',
                '--popover-foreground' => '240 5.9% 14%',
                '--muted' => '240 4.8% 95.9%',
                '--muted-foreground' => '240 3.8% 46.1%',
                '--accent' => '240 4.8% 95.9%',
                '--accent-foreground' => '240 5.9% 14%',
                '--border' => '240 5.9% 90%',
                '--input' => '240 5.9% 90%',
                '--ring' => '240 5.9% 14%',
                '--sidebar-background' => '240 4.8% 95.9%',
                '--sidebar-foreground' => '240 3.8% 46.1%',
                '--sidebar-primary' => '240 5.9% 14%',
                '--sidebar-primary-foreground' => '0 0% 98%',
                '--sidebar-accent' => '240 4.8% 95.9%',
                '--sidebar-accent-foreground' => '240 5.9% 14%',
                '--sidebar-border' => '240 5.9% 90%',
                '--sidebar-ring' => '240 5.9% 14%',
                '--sidebar' => '240 4.8% 95.9%',
            ],
            'dark' => [
                '--background' => '240 10% 3.9%',
                '--foreground' => '0 0% 98%',
                '--card' => '240 10% 3.9%',
                '--card-foreground' => '0 0% 98%',
                '--popover' => '240 10% 3.9%',
                '--popover-foreground' => '0 0% 98%',
                '--muted' => '240 3.7% 15.9%',
                '--muted-foreground' => '240 5% 64.9%',
                '--accent' => '240 3.7% 15.9%',
                '--accent-foreground' => '0 0% 98%',
                '--border' => '240 3.7% 15.9%',
                '--input' => '240 3.7% 15.9%',
                '--ring' => '240 4.9% 83.9%',
                '--sidebar-background' => '240 3.7% 15.9%',
                '--sidebar-foreground' => '240 5% 64.9%',
                '--sidebar-primary' => '0 0% 98%',
                '--sidebar-primary-foreground' => '240 5.9% 10%',
                '--sidebar-accent' => '240 3.7% 15.9%',
                '--sidebar-accent-foreground' => '0 0% 98%',
                '--sidebar-border' => '240 3.7% 15.9%',
                '--sidebar-ring' => '240 4.9% 83.9%',
                '--sidebar' => '240 3.7% 15.9%',
            ],
        ],
        'slate' => [
            'light' => [
                '--background' => '0 0% 100%',
                '--foreground' => '222.2 47.4% 11.2%',
                '--card' => '0 0% 100%',
                '--card-foreground' => '222.2 47.4% 11.2%',
                '--popover' => '0 0% 100%',
                '--popover-foreground' => '222.2 47.4% 11.2%',
                '--muted' => '210 40% 96.1%',
                '--muted-foreground' => '215.4 16.3% 46.9%',
                '--accent' => '210 40% 96.1%',
                '--accent-foreground' => '222.2 47.4% 11.2%',
                '--border' => '214.3 31.8% 91.4%',
                '--input' => '214.3 31.8% 91.4%',
                '--ring' => '222.2 47.4% 11.2%',
                '--sidebar-background' => '210 40% 96.1%',
                '--sidebar-foreground' => '215.4 16.3% 46.9%',
                '--sidebar-primary' => '222.2 47.4% 11.2%',
                '--sidebar-primary-foreground' => '210 40% 98%',
                '--sidebar-accent' => '210 40% 96.1%',
                '--sidebar-accent-foreground' => '222.2 47.4% 11.2%',
                '--sidebar-border' => '214.3 31.8% 91.4%',
                '--sidebar-ring' => '222.2 84% 4.9%',
                '--sidebar' => '210 40% 96.1%',
            ],
            'dark' => [
                '--background' => '222.2 84% 4.9%',
                '--foreground' => '210 40% 98%',
                '--card' => '222.2 84% 4.9%',
                '--card-foreground' => '210 40% 98%',
                '--popover' => '222.2 84% 4.9%',
                '--popover-foreground' => '210 40% 98%',
                '--muted' => '217.2 32.6% 17.5%',
                '--muted-foreground' => '215 20.2% 65.1%',
                '--accent' => '217.2 32.6% 17.5%',
                '--accent-foreground' => '210 40% 98%',
                '--border' => '217.2 32.6% 17.5%',
                '--input' => '217.2 32.6% 17.5%',
                '--ring' => '224.3 76.3% 48%',
                '--sidebar-background' => '217.2 32.6% 17.5%',
                '--sidebar-foreground' => '215 20.2% 65.1%',
                '--sidebar-primary' => '210 40% 98%',
                '--sidebar-primary-foreground' => '222.2 47.4% 11.2%',
                '--sidebar-accent' => '217.2 32.6% 17.5%',
                '--sidebar-accent-foreground' => '210 40% 98%',
                '--sidebar-border' => '217.2 32.6% 17.5%',
                '--sidebar-ring' => '224.3 76.3% 48%',
                '--sidebar' => '222.2 84% 4.9%',
            ],
        ],
        'stone' => [
            'light' => [
                '--background' => '0 0% 100%',
                '--foreground' => '24 9.8% 12%',
                '--card' => '0 0% 100%',
                '--card-foreground' => '24 9.8% 12%',
                '--popover' => '0 0% 100%',
                '--popover-foreground' => '24 9.8% 12%',
                '--muted' => '60 4.8% 95.9%',
                '--muted-foreground' => '25 5.3% 44.7%',
                '--accent' => '60 4.8% 95.9%',
                '--accent-foreground' => '24 9.8% 12%',
                '--border' => '20 5.9% 90%',
                '--input' => '20 5.9% 90%',
                '--ring' => '24 9.8% 12%',
                '--sidebar-background' => '60 4.8% 95.9%',
                '--sidebar-foreground' => '25 5.3% 44.7%',
                '--sidebar-primary' => '24 9.8% 12%',
                '--sidebar-primary-foreground' => '60 9.1% 97.8%',
                '--sidebar-accent' => '60 4.8% 95.9%',
                '--sidebar-accent-foreground' => '24 9.8% 12%',
                '--sidebar-border' => '20 5.9% 90%',
                '--sidebar-ring' => '20 14.3% 4.1%',
                '--sidebar' => '60 4.8% 95.9%',
            ],
            'dark' => [
                '--background' => '20 14.3% 4.1%',
                '--foreground' => '60 9.1% 97.8%',
                '--card' => '20 14.3% 4.1%',
                '--card-foreground' => '60 9.1% 97.8%',
                '--popover' => '20 14.3% 4.1%',
                '--popover-foreground' => '60 9.1% 97.8%',
                '--muted' => '12 6.5% 15.1%',
                '--muted-foreground' => '24 5.4% 63.9%',
                '--accent' => '12 6.5% 15.1%',
                '--accent-foreground' => '60 9.1% 97.8%',
                '--border' => '12 6.5% 15.1%',
                '--input' => '12 6.5% 15.1%',
                '--ring' => '24 5.7% 82.9%',
                '--sidebar-background' => '12 6.5% 15.1%',
                '--sidebar-foreground' => '24 5.4% 63.9%',
                '--sidebar-primary' => '60 9.1% 97.8%',
                '--sidebar-primary-foreground' => '24 9.8% 10%',
                '--sidebar-accent' => '12 6.5% 15.1%',
                '--sidebar-accent-foreground' => '60 9.1% 97.8%',
                '--sidebar-border' => '12 6.5% 15.1%',
                '--sidebar-ring' => '24 5.7% 82.9%',
                '--sidebar' => '20 14.3% 4.1%',
            ],
        ],
        'gray' => [
            'light' => [
                '--background' => '0 0% 100%',
                '--foreground' => '224 35% 14%',
                '--card' => '0 0% 100%',
                '--card-foreground' => '224 35% 14%',
                '--popover' => '0 0% 100%',
                '--popover-foreground' => '224 35% 14%',
                '--muted' => '220 14.3% 95.9%',
                '--muted-foreground' => '220 8.9% 46.1%',
                '--accent' => '220 14.3% 95.9%',
                '--accent-foreground' => '224 35% 14%',
                '--border' => '220 13% 91%',
                '--input' => '220 13% 91%',
                '--ring' => '224 35% 14%',
                '--sidebar-background' => '220 14.3% 95.9%',
                '--sidebar-foreground' => '220 8.9% 46.1%',
                '--sidebar-primary' => '224 35% 14%',
                '--sidebar-primary-foreground' => '210 20% 98%',
                '--sidebar-accent' => '220 14.3% 95.9%',
                '--sidebar-accent-foreground' => '224 35% 14%',
                '--sidebar-border' => '220 13% 91%',
                '--sidebar-ring' => '224 71.4% 4.1%',
                '--sidebar' => '220 14.3% 95.9%',
            ],
            'dark' => [
                '--background' => '224 71.4% 4.1%',
                '--foreground' => '210 20% 98%',
                '--card' => '224 71.4% 4.1%',
                '--card-foreground' => '210 20% 98%',
                '--popover' => '224 71.4% 4.1%',
                '--popover-foreground' => '210 20% 98%',
                '--muted' => '215 27.9% 16.9%',
                '--muted-foreground' => '217.9 10.6% 64.9%',
                '--accent' => '215 27.9% 16.9%',
                '--accent-foreground' => '210 20% 98%',
                '--border' => '215 27.9% 16.9%',
                '--input' => '215 27.9% 16.9%',
                '--ring' => '216 12.2% 83.9%',
                '--sidebar-background' => '215 27.9% 16.9%',
                '--sidebar-foreground' => '217.9 10.6% 64.9%',
                '--sidebar-primary' => '210 20% 98%',
                '--sidebar-primary-foreground' => '224 71.4% 4.1%',
                '--sidebar-accent' => '215 27.9% 16.9%',
                '--sidebar-accent-foreground' => '210 20% 98%',
                '--sidebar-border' => '215 27.9% 16.9%',
                '--sidebar-ring' => '216 12.2% 83.9%',
                '--sidebar' => '224 71.4% 4.1%',
            ],
        ],
        'neutral' => [
            'light' => [
                '--background' => '0 0% 100%',
                '--foreground' => '0 0% 14%',
                '--card' => '0 0% 100%',
                '--card-foreground' => '0 0% 14%',
                '--popover' => '0 0% 100%',
                '--popover-foreground' => '0 0% 14%',
                '--muted' => '0 0% 96.1%',
                '--muted-foreground' => '0 0% 45.1%',
                '--accent' => '0 0% 96.1%',
                '--accent-foreground' => '0 0% 14%',
                '--border' => '0 0% 92.8%',
                '--input' => '0 0% 89.8%',
                '--ring' => '0 0% 14%',
                '--sidebar-background' => '0 0% 96.1%',
                '--sidebar-foreground' => '0 0% 45.1%',
                '--sidebar-primary' => '0 0% 14%',
                '--sidebar-primary-foreground' => '0 0% 98%',
                '--sidebar-accent' => '0 0% 96.1%',
                '--sidebar-accent-foreground' => '0 0% 14%',
                '--sidebar-border' => '0 0% 92.8%',
                '--sidebar-ring' => '0 0% 14%',
                '--sidebar' => '0 0% 96.1%',
            ],
            'dark' => [
                '--background' => '0 0% 3.9%',
                '--foreground' => '0 0% 98%',
                '--card' => '0 0% 3.9%',
                '--card-foreground' => '0 0% 98%',
                '--popover' => '0 0% 3.9%',
                '--popover-foreground' => '0 0% 98%',
                '--muted' => '0 0% 16.08%',
                '--muted-foreground' => '0 0% 63.9%',
                '--accent' => '0 0% 14.9%',
                '--accent-foreground' => '0 0% 98%',
                '--border' => '0 0% 14.9%',
                '--input' => '0 0% 14.9%',
                '--ring' => '0 0% 83.1%',
                '--sidebar-background' => '0 0% 16.08%',
                '--sidebar-foreground' => '0 0% 63.9%',
                '--sidebar-primary' => '0 0% 98%',
                '--sidebar-primary-foreground' => '0 0% 9%',
                '--sidebar-accent' => '0 0% 16.08%',
                '--sidebar-accent-foreground' => '0 0% 98%',
                '--sidebar-border' => '0 0% 14.9%',
                '--sidebar-ring' => '0 0% 83.1%',
                '--sidebar' => '0 0% 3.9%',
            ],
        ],
    ];

    /**
     * @var array<string, array{light: array<string, string>, dark: array<string, string>}>
     */
    protected static array $accentColors = [
        'xlocal' => [
            'light' => ['--primary' => '240 5.3% 15%', '--primary-foreground' => '0 0% 98%', '--ring' => '240 5.3% 15%'],
            'dark' => ['--primary' => '0 0% 98%', '--primary-foreground' => '0 0% 9%', '--ring' => '0 0% 83.1%'],
        ],
        'zinc' => [
            'light' => ['--primary' => '240 5.9% 14%', '--primary-foreground' => '0 0% 98%', '--ring' => '240 5.9% 14%'],
            'dark' => ['--primary' => '0 0% 98%', '--primary-foreground' => '240 5.9% 10%', '--ring' => '240 4.9% 83.9%'],
        ],
        'slate' => [
            'light' => ['--primary' => '222.2 47.4% 11.2%', '--primary-foreground' => '210 40% 98%', '--ring' => '222.2 47.4% 11.2%'],
            'dark' => ['--primary' => '210 40% 98%', '--primary-foreground' => '222.2 47.4% 11.2%', '--ring' => '212.7 26.8% 83.9%'],
        ],
        'stone' => [
            'light' => ['--primary' => '24 9.8% 12%', '--primary-foreground' => '60 9.1% 97.8%', '--ring' => '24 9.8% 12%'],
            'dark' => ['--primary' => '60 9.1% 97.8%', '--primary-foreground' => '24 9.8% 10%', '--ring' => '24 5.7% 82.9%'],
        ],
        'gray' => [
            'light' => ['--primary' => '224 35% 14%', '--primary-foreground' => '210 20% 98%', '--ring' => '224 35% 14%'],
            'dark' => ['--primary' => '210 20% 98%', '--primary-foreground' => '224 71.4% 4.1%', '--ring' => '216 12.2% 83.9%'],
        ],
        'neutral' => [
            'light' => ['--primary' => '0 0% 14%', '--primary-foreground' => '0 0% 98%', '--ring' => '0 0% 14%'],
            'dark' => ['--primary' => '0 0% 98%', '--primary-foreground' => '0 0% 9%', '--ring' => '0 0% 83.1%'],
        ],
        'red' => [
            'light' => ['--primary' => '0 72.2% 50.6%', '--primary-foreground' => '0 0% 98%', '--ring' => '0 72.2% 50.6%'],
            'dark' => ['--primary' => '0 72.2% 50.6%', '--primary-foreground' => '0 0% 98%', '--ring' => '0 72.2% 50.6%'],
        ],
        'rose' => [
            'light' => ['--primary' => '346.8 77.2% 49.8%', '--primary-foreground' => '0 0% 98%', '--ring' => '346.8 77.2% 49.8%'],
            'dark' => ['--primary' => '346.8 77.2% 49.8%', '--primary-foreground' => '0 0% 98%', '--ring' => '346.8 77.2% 49.8%'],
        ],
        'orange' => [
            'light' => ['--primary' => '24.6 95% 53.1%', '--primary-foreground' => '0 0% 98%', '--ring' => '24.6 95% 53.1%'],
            'dark' => ['--primary' => '20.5 90.2% 48.2%', '--primary-foreground' => '0 0% 98%', '--ring' => '20.5 90.2% 48.2%'],
        ],
        'green' => [
            'light' => ['--primary' => '142.1 76.2% 36.3%', '--primary-foreground' => '0 0% 98%', '--ring' => '142.1 76.2% 36.3%'],
            'dark' => ['--primary' => '142.1 70.6% 45.3%', '--primary-foreground' => '0 0% 98%', '--ring' => '142.1 70.6% 45.3%'],
        ],
        'blue' => [
            'light' => ['--primary' => '221.2 83.2% 53.3%', '--primary-foreground' => '210 40% 98%', '--ring' => '221.2 83.2% 53.3%'],
            'dark' => ['--primary' => '217.2 91.2% 59.8%', '--primary-foreground' => '222.2 47.4% 11.2%', '--ring' => '217.2 91.2% 59.8%'],
        ],
        'yellow' => [
            'light' => ['--primary' => '47.9 95.8% 51.2%', '--primary-foreground' => '26 83.3% 14.1%', '--ring' => '47.9 95.8% 51.2%'],
            'dark' => ['--primary' => '47.9 95.8% 51.2%', '--primary-foreground' => '26 83.3% 14.1%', '--ring' => '47.9 95.8% 51.2%'],
        ],
        'violet' => [
            'light' => ['--primary' => '262.1 83.3% 58%', '--primary-foreground' => '210 40% 98%', '--ring' => '262.1 83.3% 58%'],
            'dark' => ['--primary' => '263.4 70% 50.4%', '--primary-foreground' => '210 40% 98%', '--ring' => '263.4 70% 50.4%'],
        ],
    ];

    /**
     * Get the compiled CSS string for base/accent colors and border radius.
     */
    public static function getThemeCss(?string $accentColor, ?string $baseColor, ?string $radius): string
    {
        $accentColor = is_string($accentColor) && array_key_exists($accentColor, self::$accentColors) ? $accentColor : 'xlocal';
        $baseColor = is_string($baseColor) && array_key_exists($baseColor, self::$baseColors) ? $baseColor : 'xlocal';
        $radius = is_numeric($radius) ? $radius : '0.5';

        $lightBase = self::$baseColors[$baseColor]['light'];
        $lightAccent = self::$accentColors[$accentColor]['light'];

        $darkBase = self::$baseColors[$baseColor]['dark'];
        $darkAccent = self::$accentColors[$accentColor]['dark'];

        $css = ":root {\n";
        foreach (array_merge($lightBase, $lightAccent) as $var => $val) {
            $formattedVal = (strpos($val, 'hsl') === false) ? "hsl({$val})" : $val;
            $css .= "    {$var}: {$formattedVal};\n";
        }
        $css .= "    --radius: {$radius}rem;\n";
        $css .= "}\n\n";

        $css .= ".dark {\n";
        foreach (array_merge($darkBase, $darkAccent) as $var => $val) {
            $formattedVal = (strpos($val, 'hsl') === false) ? "hsl({$val})" : $val;
            $css .= "    {$var}: {$formattedVal};\n";
        }
        $css .= "    --radius: {$radius}rem;\n";
        $css .= "}\n";

        return $css;
    }
}
