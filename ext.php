<?php
/**
*
* @package MoT DIM v1.3.1
* @copyright (c) 2024 - 2026 Mike-on-Tour
* @license http://opensource.org/licenses/gpl-2.0.php GNU General Public License v2
*
*/

namespace mot\dim;

class ext extends \phpbb\extension\base
{
	protected $php		= array();
	protected $phpbb	= array();

	public function is_enableable()
	{
		$error_messages	= array();

		/* Get the extension's version restrictions */
		$metadata		= $this->container->get('ext.manager')->create_extension_metadata_manager($this->extension_name)->get_metadata();
		$this->php		= $this->get_ext_params($metadata['require']['php']);
		$this->phpbb	= $this->get_ext_params($metadata['extra']['soft-require']['phpbb/phpbb']);

		/* Set the language element depending on the phpBB version (3.1.x uses the $user->lang object) */
		if (phpbb_version_compare(PHPBB_VERSION, '3.2.0', '<'))
		{
			$language = $this->container->get('user');
			$language->add_lang_ext('mot/dim', 'mot_dim_ext_enable_error');
		}
		else
		{
			$language = $this->container->get('language');
			$language->add_lang('mot_dim_ext_enable_error', 'mot/dim');
		}

		/* Check requirements */
		if (!$this->php_requirement())
		{
			$error_messages[] = $language->lang('MOT_DIM_PHP_VERSION_ERROR', $this->php['min_ver'], $this->php['below_ver']);
		}

		if (!$this->phpbb_requirement())
		{
			$error_messages[] = $language->lang('MOT_DIM_ERROR_MESSAGE_PHPBB_VERSION', $this->phpbb['min_ver'], $this->phpbb['below_ver']);
		}

		if (!empty($error_messages))
		{
			/* Insert general message at the beginning */
			array_unshift($error_messages, $language->lang('MOT_DIM_ERROR_EXTENSION_NOT_ENABLE', $language->lang('MOT_DIM_EXT_NAME')), '');
			/* phpBB versions before 3.3.0 must use 'trigger_error' */
			if (phpbb_version_compare(PHPBB_VERSION, '3.3.0', '<'))
			{
				$error_messages = implode('<br>', $error_messages);
				trigger_error($error_messages, E_USER_WARNING);
			}
		}
		return empty($error_messages) ? true : $error_messages;
	}

	protected function php_requirement()
	{
		return phpbb_version_compare(PHP_VERSION, $this->php['min_ver'], $this->php['gt']) && phpbb_version_compare(PHP_VERSION, $this->php['below_ver'], $this->php['lt']);
	}

	protected function phpbb_requirement()
	{
		return phpbb_version_compare(PHPBB_VERSION, $this->phpbb['min_ver'], $this->phpbb['gt']) && phpbb_version_compare(PHPBB_VERSION, $this->phpbb['below_ver'], $this->phpbb['lt']);
	}

	/*
	* Get the minimum and maximum versions of PHP and phpBB from the composer.json file and set the variables accordingly
	*/
	protected function get_ext_params($version_constraint)
	{
		$versions = html_entity_decode($version_constraint, ENT_COMPAT, 'UTF-8');
		preg_match("/(?'gt'>=?)(?'min'\d+.\d+(.\d+)?),[ ]?(?'lt'<=?)(?'max'\d+.\d+(.\d+)?(@[a-z]{1,4})?)/", $versions, $matches);
		return array(
			'min_ver'	=> $matches['min'],
			'gt'		=> $matches['gt'],
			'below_ver'	=> $matches['max'],
			'lt'		=> $matches['lt'],
		);
	}
}
