<?php
/**
 * INTER-Mediator
 * Copyright (c) INTER-Mediator Directive Committee (http://inter-mediator.org)
 * This project started at the end of 2009 by Masayuki Nii msyk@msyk.net.
 *
 * INTER-Mediator is supplied under MIT License.
 * Please see the full license for details:
 * https://github.com/INTER-Mediator/INTER-Mediator/blob/master/dist-docs/License.txt
 *
 * @copyright     Copyright (c) INTER-Mediator Directive Committee (http://inter-mediator.org)
 * @link          https://inter-mediator.com/
 * @license       http://www.opensource.org/licenses/mit-license.php MIT License
 */

namespace INTERMediator\Data_Converter;

use INTERMediator\Locale\IMLocale;
use NumberFormatter;

/**
 *
 */
class NumberBase implements DataConverter
{
    /** @var string
     */
    protected string $decimalMark;
    /** @var string
     */
    protected string $thSepMark;
    /** @var string
     */
    protected string $currencyMark;
    /** @var bool
     */
    protected bool $useMbstring;
    /** @var string
     */
    protected string $choosenLocale;
    /** @var object
     */
    protected object $formatter;

    /**
     */
    public function __construct()
    {
        IMLocale::setLocale(LC_ALL);
        $this->choosenLocale = IMLocale::$choosenLocale;
        $this->useMbstring = IMLocale::$useMbstring;
        $this->formatter = new NumberFormatter($this->choosenLocale, 2 /*NumberFormatter::CURRENCY*/);
        $this->decimalMark = strval($this->formatter->getSymbol(0 /*NumberFormatter::DECIMAL_SEPARATOR_SYMBOL*/));
        $this->thSepMark = strval($this->formatter->getSymbol(1 /*NumberFormatter::GROUPING_SEPARATOR_SYMBOL*/));
        $this->currencyMark = strval($this->formatter->getSymbol(8 /*NumberFormatter::CURRENCY_SYMBOL*/));
    }

    /** @param string $str
     * @return string|null
     */
    public function converterFromUserToDB(string $str): string|null
    {
        $str = mb_convert_kana($str, "a");
        $comp = explode(strlen($this->decimalMark) > 0 ? $this->decimalMark : '.', $str);
        $intPart = intval(str_replace($this->thSepMark, '', $comp[0]));
        if (isset($comp[1])) {
            return (string)(floatval("{$intPart}.{$comp[1]}"));
        } else {
            return (string)$intPart;
        }
    }

    /**
     * @param string|null $str
     * @return string
     */
    function converterFromDBtoUser(string|null $str): string
    {
        if (is_null($str)) {
            return '';
        }
        return $str;
    }
}
