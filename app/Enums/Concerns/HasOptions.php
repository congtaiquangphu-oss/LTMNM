<?php

namespace App\Enums\Concerns;

/**
 * Trait dùng chung cho các enum có nhãn tiếng Việt.
 *
 * VÌ SAO dùng trait: 4 enum đều cần hàm options() giống hệt nhau để đổ vào thẻ <select>;
 * viết 1 lần trong trait rồi "use" ở mỗi enum, thay vì chép lại 4 lần.
 */
trait HasOptions
{
    abstract public function label(): string;

    /**
     * Mảng [giá trị lưu CSDL => nhãn hiển thị], VD ['pending' => 'Chờ xác nhận', ...].
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
