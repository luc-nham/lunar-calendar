<?php

declare(strict_types=1);

namespace LucNham\LunarCalendar\Calendar;

/**
 * Localized names. Supported locales: "vi" (default), "en", "zh".
 *
 * @internal
 */
final class Labels
{
    public const STEMS = [
        'vi' => ['Giáp', 'Ất', 'Bính', 'Đinh', 'Mậu', 'Kỷ', 'Canh', 'Tân', 'Nhâm', 'Quý'],
        'en' => ['Jia', 'Yi', 'Bing', 'Ding', 'Wu', 'Ji', 'Geng', 'Xin', 'Ren', 'Gui'],
        'zh' => ['甲', '乙', '丙', '丁', '戊', '己', '庚', '辛', '壬', '癸'],
    ];

    public const BRANCHES = [
        'vi' => ['Tý', 'Sửu', 'Dần', 'Mão', 'Thìn', 'Tị', 'Ngọ', 'Mùi', 'Thân', 'Dậu', 'Tuất', 'Hợi'],
        'en' => ['Zi', 'Chou', 'Yin', 'Mao', 'Chen', 'Si', 'Wu', 'Wei', 'Shen', 'You', 'Xu', 'Hai'],
        'zh' => ['子', '丑', '寅', '卯', '辰', '巳', '午', '未', '申', '酉', '戌', '亥'],
    ];

    /** Indexed by SolarTerm value (= solar longitude / 15, 0 = March equinox). */
    public const SOLAR_TERMS = [
        'vi' => [
            'Xuân phân', 'Thanh minh', 'Cốc vũ', 'Lập hạ', 'Tiểu mãn', 'Mang chủng',
            'Hạ chí', 'Tiểu thử', 'Đại thử', 'Lập thu', 'Xử thử', 'Bạch lộ',
            'Thu phân', 'Hàn lộ', 'Sương giáng', 'Lập đông', 'Tiểu tuyết', 'Đại tuyết',
            'Đông chí', 'Tiểu hàn', 'Đại hàn', 'Lập xuân', 'Vũ thủy', 'Kinh trập',
        ],
        'en' => [
            'Spring Equinox', 'Pure Brightness', 'Grain Rain', 'Start of Summer', 'Grain Buds', 'Grain in Ear',
            'Summer Solstice', 'Minor Heat', 'Major Heat', 'Start of Autumn', 'End of Heat', 'White Dew',
            'Autumn Equinox', 'Cold Dew', "Frost's Descent", 'Start of Winter', 'Minor Snow', 'Major Snow',
            'Winter Solstice', 'Minor Cold', 'Major Cold', 'Start of Spring', 'Rain Water', 'Awakening of Insects',
        ],
        'zh' => [
            '春分', '清明', '谷雨', '立夏', '小满', '芒种', '夏至', '小暑', '大暑', '立秋', '处暑', '白露',
            '秋分', '寒露', '霜降', '立冬', '小雪', '大雪', '冬至', '小寒', '大寒', '立春', '雨水', '惊蛰',
        ],
    ];

    public static function baseLocale(string $locale): string
    {
        $normalized = strtolower($locale);
        $sep = strcspn($normalized, '_-');

        return $sep > 0 ? substr($normalized, 0, $sep) : 'vi';
    }

    /**
     * @param array<string, list<string>> $table
     */
    public static function get(array $table, int $index, string $locale): string
    {
        $normalized = strtolower($locale);
        $list = $table[$normalized] ?? $table[self::baseLocale($normalized)] ?? $table['vi'];

        return $list[$index];
    }
}
