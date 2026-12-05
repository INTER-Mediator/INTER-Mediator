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

/**
 *
 */
class HTMLString implements DataConverter
{
    /** @var bool
     */
    protected bool $autolink = false;
    /** @var bool
     */
    protected bool $noescape = false;

    /** @param string|bool $option
     */
    public function __construct(string|bool|int $option = false)
    {
        if ($option) {
            if (in_array(strtolower(strval($option)), array('true', 'autolink')) || $option === true) {
                $this->autolink = true;
            }
            if (strtolower(strval($option)) === 'noescape') {
                $this->noescape = true;
            }
        }
    }

    /** @param string $str
     * @return string|null
     */
    public function converterFromUserToDB(string $str): string|null
    {
        return $str;
    }

    /** @param string|null $str
     * @return string
     */
    public function converterFromDBtoUser(string|null $str): string
    {
        if (is_null($str)) {
            return "";
        }
        if (!$this->noescape) {
            $str = $this->replaceTags($str);
        }
        $str = $this->replaceCRLF($str);
        if ($this->autolink) {
            $str = $this->replaceLinkToATag($str);
        }
        return $str;
    }

    /** @param string|null $str
     * @return string|null
     */
    protected function replaceTags(string|null $str): string|null
    {
        if (is_null($str)) {
            return null;
        }
        return str_replace(">", "&gt;",
            str_replace("<", "&lt;",
                str_replace("'", "&#39;",
                    str_replace('"', "&quot;",
                        str_replace("&", "&amp;", $str)))));

    }

    /** @param string|null $str
     * @return string|null
     */
    protected function replaceCRLF(string|null $str): string|null
    {
        if (is_null($str)) {
            return null;
        }
        return str_replace("\n", "<br />",
            str_replace("\r", "<br />",
                str_replace("\r\n", "<br />", $str)));
    }

    /** @param string|null $str
     * @return string|null
     */
    protected function replaceLinkToATag(string|null $str): string|null
    {
        if (is_null($str)) {
            return null;
        }
        return strval(preg_replace("/(https?|ftp)(:\\/\\/[-_.!~*\\'()a-zA-Z0-9;\\/?:\\@&=+\\$,%#]+)/i",
            "<a href=\"\\0\" target=\"_blank\">\\0</a>", $str));
    }
}
