CREATE TABLE IF NOT EXISTS `image_billing` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `RECORD_ID` int(10) unsigned NOT NULL,
  `project_code` text CHARACTER SET utf8,
  `subset_name` text CHARACTER SET utf8,
  `image_name` text CHARACTER SET utf8,
  `file_type` text CHARACTER SET utf8,
  `highest_level_retouch` int(11) NOT NULL DEFAULT '0',
  `highest_level_correction` int(11) NOT NULL DEFAULT '0',
  `highest_level_special_effect` int(11) NOT NULL DEFAULT '0',
  `num_pip` int(11) NOT NULL DEFAULT '0',
  `num_pct` int(11) NOT NULL DEFAULT '0',
  `num_rt_silo` int(11) NOT NULL DEFAULT '0',
  `num_rt_l1` int(11) NOT NULL DEFAULT '0',
  `num_rt_l2` int(11) NOT NULL DEFAULT '0',
  `num_rt_l3` int(11) NOT NULL DEFAULT '0',
  `num_rt_l4` int(11) NOT NULL DEFAULT '0',
  `num_cx_l1` int(11) NOT NULL DEFAULT '0',
  `num_cx_l2` int(11) NOT NULL DEFAULT '0',
  `num_cx_l3` int(11) NOT NULL DEFAULT '0',
  `num_cx_l4` int(11) NOT NULL DEFAULT '0',
  `num_se_l1` int(11) NOT NULL DEFAULT '0',
  `num_se_l2` int(11) NOT NULL DEFAULT '0',
  `num_se_l3` int(11) NOT NULL DEFAULT '0',
  `num_se_l4` int(11) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `proj_search` (`project_code`(6))
) ENGINE=MyISAM  DEFAULT CHARSET=utf8 AUTO_INCREMENT=1 ;



CREATE TABLE IF NOT EXISTS `image_version_history` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `RECORD_ID` int(10) unsigned NOT NULL,
  `project_code` text CHARACTER SET utf8,
  `subset_name` text CHARACTER SET utf8,
  `image_name` text CHARACTER SET utf8,
  `action` text CHARACTER SET utf8,
  `action_date` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `action_user` varchar(100) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  KEY `image_search_cf` (`image_name`(15)),
  KEY `action_search` (`action`(100))
) ENGINE=MyISAM  DEFAULT CHARSET=utf8 AUTO_INCREMENT=1 ;
