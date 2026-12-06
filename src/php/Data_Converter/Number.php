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

use Exception;

/**
 *
 */
class Number extends NumberBase
{
    /** @var int
     */
    private int $d;

    private bool $isZeroNoString = false;

    /**
     * @param int|bool $digits
     * @throws Exception
     */
    function __construct(int|bool $digits = 0)
    {
        parent::__construct();
        if ($digits === true) {
            $this->isZeroNoString = true;
            $this->d = 0;
        } else {
            $this->d = intval($digits);
        }
    }

    /** @param string|null $str
     * @return string
     */
    function converterFromDBtoUser(string|null $str): string
    {
        if ($this->isZeroNoString && floatval($str) === 0.0) {
            return '';
        }
        return number_format((float)$str, $this->d, $this->decimalMark, $this->thSepMark);
    }
}
