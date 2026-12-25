<?php

use Xinax\LaravelGettext\LaravelGettext;

if (!function_exists('_i')) {
    /**
     * Translate a formatted string based on printf formats
     * Can be use an array on args or use the number of the arguments
     *
     * @param string $message the message to translate
     * @param mixed|null $args the tokens values used inside the $message
     *
     * @return string the message translated and formatted
     */
    function _i(string $message, mixed $args = null): string
    {
        $translation = app(LaravelGettext::class)->translate($message);

        if ($translation === '') {
            /**
             * If translations are missing returns
             * the original message.
             *
             * @see https://github.com/symfony/symfony/issues/13483
             */
            $translation = $message;
        }

        if ($args === null) {
            return $translation;
        }

        if (!is_array($args)) {
            $args = array_slice(func_get_args(), 1);
        }
        elseif (!array_is_list($args)) {
            $new_args = [];
            foreach ($args as $key => $value) {
                $translation = str_replace("{{$key}}", $value, $translation, $count);
                if ($count === 0) {
                    $new_args[] = $value;
                }
            }
            $args = $new_args;
        }


        return $args ? vsprintf($translation, $args) : $translation;
    }
}

if (!function_exists('__')) {
    /**
     * Translate a formatted string based on printf formats
     * Can be use an array on args or use the number of the arguments
     *
     * @param string $message the message to translate
     * @param mixed|null $args the tokens values used inside the $message
     *
     * @return string the message translated and formatted
     */
    function __(string $message, mixed $args = null): string
    {
        return _i($message, $args);
    }
}

if (!function_exists('_')) {
    /**
     * Generic translation function
     *
     * @param $message
     * @param null $args
     * @return string
     */
    function _(string $message, $args = null): string
    {
        return _i($message, $args);
    }
}

if (!function_exists('_n')) {
    /**
     * Translate a formatted pluralized string based on printf formats
     * Can be use an array on args or use the number of the arguments
     *
     * @param string $singular the singular message to be translated
     * @param string $plural the plural message to be translated if the $count > 1
     * @param int $count the number of occurrence to be used to pluralize the $singular
     * @param mixed|null $args the tokens values used inside $singular or $plural
     *
     * @return string the message translated, pluralized and formatted
     */
    function _n(string $singular, string $plural, int $count, mixed $args = null): string
    {
        $translator = app(LaravelGettext::class);
        $message = $translator->translatePlural($singular, $plural, $count);

        if (isset($args) && !is_array($args)) {
            $args = array_slice(func_get_args(), 3);
        }
        return $args ? vsprintf($message, $args) : $message;
    }
}

if (!function_exists('_s')) {
    /**
     * Translate a formatted pluralized string based on printf formats mixed with the Symfony format
     * Can be use an array on args or use the number of the arguments
     *
     * <b>Only works if Symfony is the used backend</b>
     *
     * @param string $message The one line message containing the different pluralization separated by pipes
     *                               See Symfony translation documentation
     * @param int $count the number of occurrence to be used to pluralize the $singular
     * @param mixed|null $args the tokens values used inside $singular or $plural
     *
     * @return string the message translated, pluralized and formatted
     */
    function _s(string $message, int $count, mixed $args = null): string
    {
        $translator = app(LaravelGettext::class);
        $message = $translator->getTranslator()->translatePluralInline($message, $count);

        if (isset($args) && !is_array($args)) {
            $args = array_slice(func_get_args(), 2);
        }
        return $args ? vsprintf($message, $args) : $message;
    }
}
