<?php
namespace cloudflow
{

	class api_helper
	{
		private static $session = null;
		private static $address = null;

		public static function set_address($address)
		{
			api_helper::$address = $address . '/portal.cgi';
		}

		public static function set_session($session)
		{
			api_helper::$session = $session;
		}

		public static function call($method, $params)
		{
			$request = $params;
			$request['method'] = $method;
			if (api_helper::$session !== null)
				$request['session'] = api_helper::$session;
			$curl_handle = curl_init(api_helper::$address);
			curl_setopt($curl_handle, CURLOPT_POST, 1);
			curl_setopt($curl_handle, CURLOPT_POSTFIELDS, json_encode($request));
			curl_setopt($curl_handle, CURLOPT_RETURNTRANSFER, 1);
			return json_decode(curl_exec($curl_handle), true);
		}
	};

	function set_address($address)
	{
		\cloudflow\api_helper::set_address($address);
	}

	function set_session($session)
	{
		\cloudflow\api_helper::set_session($session);
	}
}

namespace cloudflow\portal
{
}

namespace cloudflow\portal
{
	function get_proofscope_url($proofscope_id)
	{
		return \cloudflow\api_helper::call('portal.get_proofscope_url', array('proofscope_id' => $proofscope_id));
	}
}

namespace cloudflow\portal
{
	function get_db_status($options)
	{
		return \cloudflow\api_helper::call('portal.get_db_status', array('options' => $options));
	}
}

namespace cloudflow\portal
{
	function get_stats()
	{
		return \cloudflow\api_helper::call('portal.get_stats', array());
	}
}

namespace cloudflow\portal
{
	function get_active_users()
	{
		return \cloudflow\api_helper::call('portal.get_active_users', array());
	}
}

namespace cloudflow\portal
{
	function get_workers_pending()
	{
		return \cloudflow\api_helper::call('portal.get_workers_pending', array());
	}
}

namespace cloudflow\portal
{
	function log($severity, $message, $url, $data, $options)
	{
		return \cloudflow\api_helper::call('portal.log', array('severity' => $severity, 'message' => $message, 'url' => $url, 'data' => $data, 'options' => $options));
	}
}

namespace cloudflow\portal
{
	function version()
	{
		return \cloudflow\api_helper::call('portal.version', array());
	}
}

namespace cloudflow\portal
{
	function setup()
	{
		return \cloudflow\api_helper::call('portal.setup', array());
	}
}

namespace cloudflow\portal
{
	function send_test_mail($smtp_to)
	{
		return \cloudflow\api_helper::call('portal.send_test_mail', array('smtp_to' => $smtp_to));
	}
}

namespace cloudflow\portal
{
	function check_file_store($path, $test_file)
	{
		return \cloudflow\api_helper::call('portal.check_file_store', array('path' => $path, 'test_file' => $test_file));
	}
}

namespace cloudflow\portal
{
	function flush($collection)
	{
		return \cloudflow\api_helper::call('portal.flush', array('collection' => $collection));
	}
}

namespace cloudflow\portal
{
	function remove_filestore($filestore)
	{
		return \cloudflow\api_helper::call('portal.remove_filestore', array('filestore' => $filestore));
	}
}

namespace cloudflow\portal
{
	function drop_blue_collar_definitions($mode)
	{
		return \cloudflow\api_helper::call('portal.drop_blue_collar_definitions', array('mode' => $mode));
	}
}

namespace cloudflow\portal
{
	function scan_addons()
	{
		return \cloudflow\api_helper::call('portal.scan_addons', array());
	}
}

namespace cloudflow\portal
{
	function get_logical($logical, $options)
	{
		return \cloudflow\api_helper::call('portal.get_logical', array('logical' => $logical, 'options' => $options));
	}
}

namespace cloudflow\portal
{
	function get_file_store_mappings($work_server, $options)
	{
		return \cloudflow\api_helper::call('portal.get_file_store_mappings', array('work_server' => $work_server, 'options' => $options));
	}
}

namespace cloudflow\attributes
{
}

namespace cloudflow\attributes
{
	function remove($attribute_id)
	{
		return \cloudflow\api_helper::call('attributes.remove', array('attribute_id' => $attribute_id));
	}
}

namespace cloudflow\attributes
{
	function list_all()
	{
		return \cloudflow\api_helper::call('attributes.list_all', array());
	}
}

namespace cloudflow\attributes
{
	function list_for_contact($contact_id)
	{
		return \cloudflow\api_helper::call('attributes.list_for_contact', array('contact_id' => $contact_id));
	}
}

namespace cloudflow\attributes
{
	function add_to_contact_by_id($contact_id, $attribute_id)
	{
		return \cloudflow\api_helper::call('attributes.add_to_contact_by_id', array('contact_id' => $contact_id, 'attribute_id' => $attribute_id));
	}
}

namespace cloudflow\attributes
{
	function add_to_contact_by_name($contact_id, $attribute_name)
	{
		return \cloudflow\api_helper::call('attributes.add_to_contact_by_name', array('contact_id' => $contact_id, 'attribute_name' => $attribute_name));
	}
}

namespace cloudflow\attributes
{
	function change_name($attribute_id, $attribute_name)
	{
		return \cloudflow\api_helper::call('attributes.change_name', array('attribute_id' => $attribute_id, 'attribute_name' => $attribute_name));
	}
}

namespace cloudflow\attributes
{
	function add($attribute_name)
	{
		return \cloudflow\api_helper::call('attributes.add', array('attribute_name' => $attribute_name));
	}
}

namespace cloudflow\scopes
{
}

namespace cloudflow\scopes
{
	function remove($scope_id)
	{
		return \cloudflow\api_helper::call('scopes.remove', array('scope_id' => $scope_id));
	}
}

namespace cloudflow\scopes
{
	function list_all()
	{
		return \cloudflow\api_helper::call('scopes.list_all', array());
	}
}

namespace cloudflow\scopes
{
	function update($scope_id, $name, $filter, $welcomepage)
	{
		return \cloudflow\api_helper::call('scopes.update', array('scope_id' => $scope_id, 'name' => $name, 'filter' => $filter, 'welcomepage' => $welcomepage));
	}
}

namespace cloudflow\scopes
{
	function add($name, $filter, $welcomepage)
	{
		return \cloudflow\api_helper::call('scopes.add', array('name' => $name, 'filter' => $filter, 'welcomepage' => $welcomepage));
	}
}

namespace cloudflow\scopes
{
	function get($name, $add_if_missing)
	{
		return \cloudflow\api_helper::call('scopes.get', array('name' => $name, 'add_if_missing' => $add_if_missing));
	}
}

namespace cloudflow\assets
{
}

namespace cloudflow\assets
{
	function get($_id)
	{
		return \cloudflow\api_helper::call('assets.get', array('_id' => $_id));
	}
}

namespace cloudflow\assets
{
	function get_with_url($url, $sub)
	{
		return \cloudflow\api_helper::call('assets.get_with_url', array('url' => $url, 'sub' => $sub));
	}
}

namespace cloudflow\assets
{
	function get_cloudflow_url($url, $sub, $type)
	{
		return \cloudflow\api_helper::call('assets.get_cloudflow_url', array('url' => $url, 'sub' => $sub, 'type' => $type));
	}
}

namespace cloudflow\assets
{
	function reset_metadata($url)
	{
		return \cloudflow\api_helper::call('assets.reset_metadata', array('url' => $url));
	}
}

namespace cloudflow\assets
{
	function reset_thumb($url)
	{
		return \cloudflow\api_helper::call('assets.reset_thumb', array('url' => $url));
	}
}

namespace cloudflow\assets
{
	function reset_render($url)
	{
		return \cloudflow\api_helper::call('assets.reset_render', array('url' => $url));
	}
}

namespace cloudflow\templates
{
}

namespace cloudflow\templates
{
	function remove($template_id)
	{
		return \cloudflow\api_helper::call('templates.remove', array('template_id' => $template_id));
	}
}

namespace cloudflow\templates
{
	function list_all()
	{
		return \cloudflow\api_helper::call('templates.list_all', array());
	}
}

namespace cloudflow\templates
{
	function update($template_id, $name, $language, $subject, $message)
	{
		return \cloudflow\api_helper::call('templates.update', array('template_id' => $template_id, 'name' => $name, 'language' => $language, 'subject' => $subject, 'message' => $message));
	}
}

namespace cloudflow\templates
{
	function add($name, $language, $subject, $message)
	{
		return \cloudflow\api_helper::call('templates.add', array('name' => $name, 'language' => $language, 'subject' => $subject, 'message' => $message));
	}
}

namespace cloudflow\templates
{
	function fill_template($template_name, $template_language, $variable_map)
	{
		return \cloudflow\api_helper::call('templates.fill_template', array('template_name' => $template_name, 'template_language' => $template_language, 'variable_map' => $variable_map));
	}
}

namespace cloudflow\panzer
{
}

namespace cloudflow\panzer
{
	function exportpdf($asset_id, $filepath)
	{
		return \cloudflow\api_helper::call('panzer.exportpdf', array('asset_id' => $asset_id, 'filepath' => $filepath));
	}
}

namespace cloudflow\panzer
{
	function get_registration($email)
	{
		return \cloudflow\api_helper::call('panzer.get_registration', array('email' => $email));
	}
}

namespace cloudflow\panzer
{
	function list_registrations()
	{
		return \cloudflow\api_helper::call('panzer.list_registrations', array());
	}
}

namespace cloudflow\panzer
{
	function disable_registration()
	{
		return \cloudflow\api_helper::call('panzer.disable_registration', array());
	}
}

namespace cloudflow\panzer\costcalc
{
	function list_all()
	{
		return \cloudflow\api_helper::call('panzer.costcalc.list', array());
	}
}

namespace cloudflow\panzer\device
{
	function get($id)
	{
		return \cloudflow\api_helper::call('panzer.device.get', array('id' => $id));
	}
}

namespace cloudflow\panzer\device
{
	function save($record)
	{
		return \cloudflow\api_helper::call('panzer.device.save', array('record' => $record));
	}
}

namespace cloudflow\panzer\device
{
	function list_all()
	{
		return \cloudflow\api_helper::call('panzer.device.list', array());
	}
}

namespace cloudflow\panzer\jobinfo
{
	function sendpjl($ip, $port, $command)
	{
		return \cloudflow\api_helper::call('panzer.jobinfo.sendpjl', array('ip' => $ip, 'port' => $port, 'command' => $command));
	}
}

namespace cloudflow\panzer\jobinfo
{
	function get($id)
	{
		return \cloudflow\api_helper::call('panzer.jobinfo.get', array('id' => $id));
	}
}

namespace cloudflow\panzer\jobinfo
{
	function remove($id)
	{
		return \cloudflow\api_helper::call('panzer.jobinfo.remove', array('id' => $id));
	}
}

namespace cloudflow\panzer\jobinfo
{
	function save($record)
	{
		return \cloudflow\api_helper::call('panzer.jobinfo.save', array('record' => $record));
	}
}

namespace cloudflow\panzer\jobinfo
{
	function send_raw($ip, $port, $command)
	{
		return \cloudflow\api_helper::call('panzer.jobinfo.send_raw', array('ip' => $ip, 'port' => $port, 'command' => $command));
	}
}

namespace cloudflow\panzer\jobinfo
{
	function setdatablob($id, $blob)
	{
		return \cloudflow\api_helper::call('panzer.jobinfo.setdatablob', array('id' => $id, 'blob' => $blob));
	}
}

namespace cloudflow\panzer\jobinfo
{
	function getdatablob($id)
	{
		return \cloudflow\api_helper::call('panzer.jobinfo.getdatablob', array('id' => $id));
	}
}

namespace cloudflow\panzer\layoutdb
{
	function get($id)
	{
		return \cloudflow\api_helper::call('panzer.layoutdb.get', array('id' => $id));
	}
}

namespace cloudflow\panzer\layoutdb
{
	function remove($id)
	{
		return \cloudflow\api_helper::call('panzer.layoutdb.remove', array('id' => $id));
	}
}

namespace cloudflow\panzer\layoutdb
{
	function save($record)
	{
		return \cloudflow\api_helper::call('panzer.layoutdb.save', array('record' => $record));
	}
}

namespace cloudflow\panzer\layoutdb
{
	function list_all()
	{
		return \cloudflow\api_helper::call('panzer.layoutdb.list', array());
	}
}

namespace cloudflow\panzer\lmsstate
{
	function list_all()
	{
		return \cloudflow\api_helper::call('panzer.lmsstate.list', array());
	}
}

namespace cloudflow\panzer\media
{
	function remove($id)
	{
		return \cloudflow\api_helper::call('panzer.media.remove', array('id' => $id));
	}
}

namespace cloudflow\panzer\media
{
	function save($record)
	{
		return \cloudflow\api_helper::call('panzer.media.save', array('record' => $record));
	}
}

namespace cloudflow\panzer\media
{
	function get($id, $size_width)
	{
		return \cloudflow\api_helper::call('panzer.media.get', array('id' => $id, 'size_width' => $size_width));
	}
}

namespace cloudflow\panzer\media
{
	function list_all()
	{
		return \cloudflow\api_helper::call('panzer.media.list', array());
	}
}

namespace cloudflow\panzer\layout
{
	function createlayout($parameters)
	{
		return \cloudflow\api_helper::call('panzer.layout.createlayout', array('parameters' => $parameters));
	}
}

namespace cloudflow\panzer\layout
{
	function createlayoutvdp($parameters)
	{
		return \cloudflow\api_helper::call('panzer.layout.createlayoutvdp', array('parameters' => $parameters));
	}
}

namespace cloudflow\panzer\layout
{
	function updateeyemarks($layout, $eyemarks)
	{
		return \cloudflow\api_helper::call('panzer.layout.updateeyemarks', array('layout' => $layout, 'eyemarks' => $eyemarks));
	}
}

namespace cloudflow\panzer\layout
{
	function applymargins($layout, $margins, $minheight)
	{
		return \cloudflow\api_helper::call('panzer.layout.applymargins', array('layout' => $layout, 'margins' => $margins, 'minheight' => $minheight));
	}
}

namespace cloudflow\panzer\layout
{
	function openfile()
	{
		return \cloudflow\api_helper::call('panzer.layout.openfile', array());
	}
}

namespace cloudflow\panzer\layout
{
	function inkcoverages($path)
	{
		return \cloudflow\api_helper::call('panzer.layout.inkcoverages', array('path' => $path));
	}
}

namespace cloudflow\panzer\layout
{
	function savelayoutdb($layout)
	{
		return \cloudflow\api_helper::call('panzer.layout.savelayoutdb', array('layout' => $layout));
	}
}

namespace cloudflow\panzer\layout
{
	function resoterlayoutdb($id)
	{
		return \cloudflow\api_helper::call('panzer.layout.resoterlayoutdb', array('id' => $id));
	}
}

namespace cloudflow\panzer\layout
{
	function savelayout($parameters)
	{
		return \cloudflow\api_helper::call('panzer.layout.savelayout', array('parameters' => $parameters));
	}
}

namespace cloudflow\panzer\layout
{
	function sendlayout($layout)
	{
		return \cloudflow\api_helper::call('panzer.layout.sendlayout', array('layout' => $layout));
	}
}

namespace cloudflow\panzer\preference
{
	function list_all()
	{
		return \cloudflow\api_helper::call('panzer.preference.list', array());
	}
}

namespace cloudflow\panzer\preference
{
	function save($record)
	{
		return \cloudflow\api_helper::call('panzer.preference.save', array('record' => $record));
	}
}

namespace cloudflow\panzer\printqueue
{
	function list_all()
	{
		return \cloudflow\api_helper::call('panzer.printqueue.list', array());
	}
}

namespace cloudflow\panzer\printqueue
{
	function remove($id)
	{
		return \cloudflow\api_helper::call('panzer.printqueue.remove', array('id' => $id));
	}
}

namespace cloudflow\panzer\printqueue
{
	function get($id)
	{
		return \cloudflow\api_helper::call('panzer.printqueue.get', array('id' => $id));
	}
}

namespace cloudflow\panzer\printqueue
{
	function save($jobdata)
	{
		return \cloudflow\api_helper::call('panzer.printqueue.save', array('jobdata' => $jobdata));
	}
}

namespace cloudflow\utils
{
}

namespace cloudflow\utils\xml
{
	function read($xml)
	{
		return \cloudflow\api_helper::call('utils.xml.read', array('xml' => $xml));
	}
}

namespace cloudflow\utils\xml
{
	function read_url($file_url)
	{
		return \cloudflow\api_helper::call('utils.xml.read_url', array('file_url' => $file_url));
	}
}

namespace cloudflow\utils\xml
{
	function write($json)
	{
		return \cloudflow\api_helper::call('utils.xml.write', array('json' => $json));
	}
}

namespace cloudflow\utils\http
{
	function post($host, $port, $url, $ssl, $data)
	{
		return \cloudflow\api_helper::call('utils.http.post', array('host' => $host, 'port' => $port, 'url' => $url, 'ssl' => $ssl, 'data' => $data));
	}
}

namespace cloudflow\utils\http
{
	function post_data($host, $port, $url, $ssl, $content_type, $data)
	{
		return \cloudflow\api_helper::call('utils.http.post_data', array('host' => $host, 'port' => $port, 'url' => $url, 'ssl' => $ssl, 'content_type' => $content_type, 'data' => $data));
	}
}

namespace cloudflow\utils
{
	function format_date($secs_since_epoch, $format, $time_zone_offset)
	{
		return \cloudflow\api_helper::call('utils.format_date', array('secs_since_epoch' => $secs_since_epoch, 'format' => $format, 'time_zone_offset' => $time_zone_offset));
	}
}

namespace cloudflow\utils
{
	function uuid()
	{
		return \cloudflow\api_helper::call('utils.uuid', array());
	}
}

namespace cloudflow\utils\csv
{
	function read($csv, $column_sep, $row_sep, $use_headers)
	{
		return \cloudflow\api_helper::call('utils.csv.read', array('csv' => $csv, 'column_sep' => $column_sep, 'row_sep' => $row_sep, 'use_headers' => $use_headers));
	}
}

namespace cloudflow\utils\csv
{
	function read_url($file_url, $column_sep, $row_sep, $use_headers)
	{
		return \cloudflow\api_helper::call('utils.csv.read_url', array('file_url' => $file_url, 'column_sep' => $column_sep, 'row_sep' => $row_sep, 'use_headers' => $use_headers));
	}
}

namespace cloudflow\utils\sql
{
	function query($db_url, $query, $params)
	{
		return \cloudflow\api_helper::call('utils.sql.query', array('db_url' => $db_url, 'query' => $query, 'params' => $params));
	}
}

namespace cloudflow\utils\sql
{
	function update($db_url, $queries)
	{
		return \cloudflow\api_helper::call('utils.sql.update', array('db_url' => $db_url, 'queries' => $queries));
	}
}

namespace cloudflow\utils
{
	function hash($data, $hash_method, $encoding)
	{
		return \cloudflow\api_helper::call('utils.hash', array('data' => $data, 'hash_method' => $hash_method, 'encoding' => $encoding));
	}
}

namespace cloudflow\archive
{
}

namespace cloudflow\archive
{
	function unzip_data($archive, $options)
	{
		return \cloudflow\api_helper::call('archive.unzip_data', array('archive' => $archive, 'options' => $options));
	}
}

namespace cloudflow\archive
{
	function unzip_files($archive, $folder, $options)
	{
		return \cloudflow\api_helper::call('archive.unzip_files', array('archive' => $archive, 'folder' => $folder, 'options' => $options));
	}
}

namespace cloudflow\archive
{
	function zip_data($archive_folder, $archive_name, $data_to_add, $options)
	{
		return \cloudflow\api_helper::call('archive.zip_data', array('archive_folder' => $archive_folder, 'archive_name' => $archive_name, 'data_to_add' => $data_to_add, 'options' => $options));
	}
}

namespace cloudflow\archive
{
	function zip_files($archive_folder, $archive_name, $files_to_add, $options)
	{
		return \cloudflow\api_helper::call('archive.zip_files', array('archive_folder' => $archive_folder, 'archive_name' => $archive_name, 'files_to_add' => $files_to_add, 'options' => $options));
	}
}

namespace cloudflow\archive
{
	function list_zip($archive, $options)
	{
		return \cloudflow\api_helper::call('archive.list_zip', array('archive' => $archive, 'options' => $options));
	}
}

namespace cloudflow\asset
{
}

namespace cloudflow\asset
{
	function create($data)
	{
		return \cloudflow\api_helper::call('asset.create', array('data' => $data));
	}
}

namespace cloudflow\asset
{
	function delete($id)
	{
		return \cloudflow\api_helper::call('asset.delete', array('id' => $id));
	}
}

namespace cloudflow\asset
{
	function delete_multiple($ids)
	{
		return \cloudflow\api_helper::call('asset.delete_multiple', array('ids' => $ids));
	}
}

namespace cloudflow\asset
{
	function delete_by_query($query, $options)
	{
		return \cloudflow\api_helper::call('asset.delete_by_query', array('query' => $query, 'options' => $options));
	}
}

namespace cloudflow\asset
{
	function get($id)
	{
		return \cloudflow\api_helper::call('asset.get', array('id' => $id));
	}
}

namespace cloudflow\asset
{
	function list_all($query, $fields)
	{
		return \cloudflow\api_helper::call('asset.list', array('query' => $query, 'fields' => $fields));
	}
}

namespace cloudflow\asset
{
	function list_with_options($query, $order_by, $fields, $options)
	{
		return \cloudflow\api_helper::call('asset.list_with_options', array('query' => $query, 'order_by' => $order_by, 'fields' => $fields, 'options' => $options));
	}
}

namespace cloudflow\asset
{
	function remove_keys($id, $keys)
	{
		return \cloudflow\api_helper::call('asset.remove_keys', array('id' => $id, 'keys' => $keys));
	}
}

namespace cloudflow\asset
{
	function remove_keys_by_query($query, $keys, $options)
	{
		return \cloudflow\api_helper::call('asset.remove_keys_by_query', array('query' => $query, 'keys' => $keys, 'options' => $options));
	}
}

namespace cloudflow\asset
{
	function set_keys($id, $key_data)
	{
		return \cloudflow\api_helper::call('asset.set_keys', array('id' => $id, 'key_data' => $key_data));
	}
}

namespace cloudflow\asset
{
	function set_keys_by_query($query, $key_data, $options)
	{
		return \cloudflow\api_helper::call('asset.set_keys_by_query', array('query' => $query, 'key_data' => $key_data, 'options' => $options));
	}
}

namespace cloudflow\asset
{
	function update($data)
	{
		return \cloudflow\api_helper::call('asset.update', array('data' => $data));
	}
}

namespace cloudflow\asset
{
	function add_crop_zone($asset, $crop_zone)
	{
		return \cloudflow\api_helper::call('asset.add_crop_zone', array('asset' => $asset, 'crop_zone' => $crop_zone));
	}
}

namespace cloudflow\asset
{
	function add_tag($asset, $tag)
	{
		return \cloudflow\api_helper::call('asset.add_tag', array('asset' => $asset, 'tag' => $tag));
	}
}

namespace cloudflow\asset
{
	function add_to_database($url)
	{
		return \cloudflow\api_helper::call('asset.add_to_database', array('url' => $url));
	}
}

namespace cloudflow\asset
{
	function create_anonymous_url($url, $options)
	{
		return \cloudflow\api_helper::call('asset.create_anonymous_url', array('url' => $url, 'options' => $options));
	}
}

namespace cloudflow\asset
{
	function download($url)
	{
		return \cloudflow\api_helper::call('asset.download', array('url' => $url));
	}
}

namespace cloudflow\asset
{
	function export_xfdf_with_options($asset_url, $xfdf_url, $options)
	{
		return \cloudflow\api_helper::call('asset.export_xfdf_with_options', array('asset_url' => $asset_url, 'xfdf_url' => $xfdf_url, 'options' => $options));
	}
}

namespace cloudflow\asset
{
	function export_xfdf($asset_url, $xfdf_url)
	{
		return \cloudflow\api_helper::call('asset.export_xfdf', array('asset_url' => $asset_url, 'xfdf_url' => $xfdf_url));
	}
}

namespace cloudflow\asset
{
	function get_by_url($url)
	{
		return \cloudflow\api_helper::call('asset.get_by_url', array('url' => $url));
	}
}

namespace cloudflow\asset
{
	function get_crop_zones($asset)
	{
		return \cloudflow\api_helper::call('asset.get_crop_zones', array('asset' => $asset));
	}
}

namespace cloudflow\asset
{
	function get_tags($asset)
	{
		return \cloudflow\api_helper::call('asset.get_tags', array('asset' => $asset));
	}
}

namespace cloudflow\asset
{
	function has_all_tags($asset, $tags)
	{
		return \cloudflow\api_helper::call('asset.has_all_tags', array('asset' => $asset, 'tags' => $tags));
	}
}

namespace cloudflow\asset
{
	function has_at_least_one_tag($asset, $tags)
	{
		return \cloudflow\api_helper::call('asset.has_at_least_one_tag', array('asset' => $asset, 'tags' => $tags));
	}
}

namespace cloudflow\asset
{
	function has_tag($asset, $tag)
	{
		return \cloudflow\api_helper::call('asset.has_tag', array('asset' => $asset, 'tag' => $tag));
	}
}

namespace cloudflow\asset
{
	function list_with_tag_query($query, $tag_query, $tag_mode, $fields)
	{
		return \cloudflow\api_helper::call('asset.list_with_tag_query', array('query' => $query, 'tag_query' => $tag_query, 'tag_mode' => $tag_mode, 'fields' => $fields));
	}
}

namespace cloudflow\asset
{
	function list_with_tag_query_and_options($query, $tag_query, $tag_mode, $order_by, $fields, $options)
	{
		return \cloudflow\api_helper::call('asset.list_with_tag_query_and_options', array('query' => $query, 'tag_query' => $tag_query, 'tag_mode' => $tag_mode, 'order_by' => $order_by, 'fields' => $fields, 'options' => $options));
	}
}

namespace cloudflow\asset
{
	function remove_crop_zone($asset, $crop_zone_id)
	{
		return \cloudflow\api_helper::call('asset.remove_crop_zone', array('asset' => $asset, 'crop_zone_id' => $crop_zone_id));
	}
}

namespace cloudflow\asset
{
	function remove_tag($asset, $tag)
	{
		return \cloudflow\api_helper::call('asset.remove_tag', array('asset' => $asset, 'tag' => $tag));
	}
}

namespace cloudflow\asset
{
	function update_crop_zone($asset, $crop_zone)
	{
		return \cloudflow\api_helper::call('asset.update_crop_zone', array('asset' => $asset, 'crop_zone' => $crop_zone));
	}
}

namespace cloudflow\asset
{
	function set_priority($asset, $priority)
	{
		return \cloudflow\api_helper::call('asset.set_priority', array('asset' => $asset, 'priority' => $priority));
	}
}

namespace cloudflow\asset
{
	function import_xfdf($asset_url, $xfdf_url, $user_id, $options)
	{
		return \cloudflow\api_helper::call('asset.import_xfdf', array('asset_url' => $asset_url, 'xfdf_url' => $xfdf_url, 'user_id' => $user_id, 'options' => $options));
	}
}

namespace cloudflow\asset
{
	function remove_tiles($url, $thumb)
	{
		return \cloudflow\api_helper::call('asset.remove_tiles', array('url' => $url, 'thumb' => $thumb));
	}
}

namespace cloudflow\asset
{
	function add_comment($asset_id, $note_id, $comment, $options)
	{
		return \cloudflow\api_helper::call('asset.add_comment', array('asset_id' => $asset_id, 'note_id' => $note_id, 'comment' => $comment, 'options' => $options));
	}
}

namespace cloudflow\asset
{
	function add_comment_by_url($asset_url, $note_id, $comment, $options)
	{
		return \cloudflow\api_helper::call('asset.add_comment_by_url', array('asset_url' => $asset_url, 'note_id' => $note_id, 'comment' => $comment, 'options' => $options));
	}
}

namespace cloudflow\asset
{
	function add_note($asset_id, $note, $options)
	{
		return \cloudflow\api_helper::call('asset.add_note', array('asset_id' => $asset_id, 'note' => $note, 'options' => $options));
	}
}

namespace cloudflow\asset
{
	function add_note_by_url($asset_url, $note, $options)
	{
		return \cloudflow\api_helper::call('asset.add_note_by_url', array('asset_url' => $asset_url, 'note' => $note, 'options' => $options));
	}
}

namespace cloudflow\asset
{
	function delete_note($asset_id, $note, $options)
	{
		return \cloudflow\api_helper::call('asset.delete_note', array('asset_id' => $asset_id, 'note' => $note, 'options' => $options));
	}
}

namespace cloudflow\asset
{
	function delete_note_by_url($asset_url, $note, $options)
	{
		return \cloudflow\api_helper::call('asset.delete_note_by_url', array('asset_url' => $asset_url, 'note' => $note, 'options' => $options));
	}
}

namespace cloudflow\asset
{
	function get_notes2($asset_id, $options)
	{
		return \cloudflow\api_helper::call('asset.get_notes2', array('asset_id' => $asset_id, 'options' => $options));
	}
}

namespace cloudflow\asset
{
	function get_notes_by_url($asset_url, $options)
	{
		return \cloudflow\api_helper::call('asset.get_notes_by_url', array('asset_url' => $asset_url, 'options' => $options));
	}
}

namespace cloudflow\asset
{
	function save_note($asset_id, $note, $options)
	{
		return \cloudflow\api_helper::call('asset.save_note', array('asset_id' => $asset_id, 'note' => $note, 'options' => $options));
	}
}

namespace cloudflow\asset
{
	function save_note_by_url($asset_url, $note, $options)
	{
		return \cloudflow\api_helper::call('asset.save_note_by_url', array('asset_url' => $asset_url, 'note' => $note, 'options' => $options));
	}
}

namespace cloudflow\asset
{
	function get_notes($asset)
	{
		return \cloudflow\api_helper::call('asset.get_notes', array('asset' => $asset));
	}
}

namespace cloudflow\auth
{
}

namespace cloudflow\auth
{
	function create_session($user_name, $options)
	{
		return \cloudflow\api_helper::call('auth.create_session', array('user_name' => $user_name, 'options' => $options));
	}
}

namespace cloudflow\auth
{
	function create_session_with_expiry($user_name, $user_pass, $expiry)
	{
		return \cloudflow\api_helper::call('auth.create_session_with_expiry', array('user_name' => $user_name, 'user_pass' => $user_pass, 'expiry' => $expiry));
	}
}

namespace cloudflow\auth
{
	function generate_oauth2_url($provider)
	{
		return \cloudflow\api_helper::call('auth.generate_oauth2_url', array('provider' => $provider));
	}
}

namespace cloudflow\auth
{
	function get_current_user()
	{
		return \cloudflow\api_helper::call('auth.get_current_user', array());
	}
}

namespace cloudflow\auth
{
	function login($user_name, $user_pass)
	{
		return \cloudflow\api_helper::call('auth.login', array('user_name' => $user_name, 'user_pass' => $user_pass));
	}
}

namespace cloudflow\registry
{
}

namespace cloudflow\registry\cfapp
{
	function create($data)
	{
		return \cloudflow\api_helper::call('registry.cfapp.create', array('data' => $data));
	}
}

namespace cloudflow\registry\cfapp
{
	function delete($id)
	{
		return \cloudflow\api_helper::call('registry.cfapp.delete', array('id' => $id));
	}
}

namespace cloudflow\registry\cfapp
{
	function delete_multiple($ids)
	{
		return \cloudflow\api_helper::call('registry.cfapp.delete_multiple', array('ids' => $ids));
	}
}

namespace cloudflow\registry\cfapp
{
	function delete_by_query($query, $options)
	{
		return \cloudflow\api_helper::call('registry.cfapp.delete_by_query', array('query' => $query, 'options' => $options));
	}
}

namespace cloudflow\registry\cfapp
{
	function get($id)
	{
		return \cloudflow\api_helper::call('registry.cfapp.get', array('id' => $id));
	}
}

namespace cloudflow\registry\cfapp
{
	function list_all($query, $fields)
	{
		return \cloudflow\api_helper::call('registry.cfapp.list', array('query' => $query, 'fields' => $fields));
	}
}

namespace cloudflow\registry\cfapp
{
	function list_with_options($query, $order_by, $fields, $options)
	{
		return \cloudflow\api_helper::call('registry.cfapp.list_with_options', array('query' => $query, 'order_by' => $order_by, 'fields' => $fields, 'options' => $options));
	}
}

namespace cloudflow\registry\cfapp
{
	function update($data)
	{
		return \cloudflow\api_helper::call('registry.cfapp.update', array('data' => $data));
	}
}

namespace cloudflow\curve
{
}

namespace cloudflow\curve
{
	function interpolate($curve_json)
	{
		return \cloudflow\api_helper::call('curve.interpolate', array('curve_json' => $curve_json));
	}
}

namespace cloudflow\curve
{
	function read_file($url)
	{
		return \cloudflow\api_helper::call('curve.read_file', array('url' => $url));
	}
}

namespace cloudflow\curve
{
	function write_file($data, $url, $options)
	{
		return \cloudflow\api_helper::call('curve.write_file', array('data' => $data, 'url' => $url, 'options' => $options));
	}
}

namespace cloudflow\curve
{
	function cgats_import($cgats_file)
	{
		return \cloudflow\api_helper::call('curve.cgats_import', array('cgats_file' => $cgats_file));
	}
}

namespace cloudflow\custom_objects
{
}

namespace cloudflow\custom_objects
{
	function create($collection, $data)
	{
		return \cloudflow\api_helper::call('custom_objects.create', array('collection' => $collection, 'data' => $data));
	}
}

namespace cloudflow\custom_objects
{
	function delete($collection, $id)
	{
		return \cloudflow\api_helper::call('custom_objects.delete', array('collection' => $collection, 'id' => $id));
	}
}

namespace cloudflow\custom_objects
{
	function delete_multiple($collection, $ids)
	{
		return \cloudflow\api_helper::call('custom_objects.delete_multiple', array('collection' => $collection, 'ids' => $ids));
	}
}

namespace cloudflow\custom_objects
{
	function delete_by_query($collection, $query, $options)
	{
		return \cloudflow\api_helper::call('custom_objects.delete_by_query', array('collection' => $collection, 'query' => $query, 'options' => $options));
	}
}

namespace cloudflow\custom_objects
{
	function delete_many($collection, $query)
	{
		return \cloudflow\api_helper::call('custom_objects.delete_many', array('collection' => $collection, 'query' => $query));
	}
}

namespace cloudflow\custom_objects
{
	function get($collection, $id)
	{
		return \cloudflow\api_helper::call('custom_objects.get', array('collection' => $collection, 'id' => $id));
	}
}

namespace cloudflow\custom_objects
{
	function list_all($collection, $query, $fields)
	{
		return \cloudflow\api_helper::call('custom_objects.list', array('collection' => $collection, 'query' => $query, 'fields' => $fields));
	}
}

namespace cloudflow\custom_objects
{
	function list_with_options($collection, $query, $order_by, $fields, $options)
	{
		return \cloudflow\api_helper::call('custom_objects.list_with_options', array('collection' => $collection, 'query' => $query, 'order_by' => $order_by, 'fields' => $fields, 'options' => $options));
	}
}

namespace cloudflow\custom_objects
{
	function remove_keys($collection, $id, $keys)
	{
		return \cloudflow\api_helper::call('custom_objects.remove_keys', array('collection' => $collection, 'id' => $id, 'keys' => $keys));
	}
}

namespace cloudflow\custom_objects
{
	function set_is_scoped($collection, $is_scoped)
	{
		return \cloudflow\api_helper::call('custom_objects.set_is_scoped', array('collection' => $collection, 'is_scoped' => $is_scoped));
	}
}

namespace cloudflow\custom_objects
{
	function set_keys($collection, $id, $key_data)
	{
		return \cloudflow\api_helper::call('custom_objects.set_keys', array('collection' => $collection, 'id' => $id, 'key_data' => $key_data));
	}
}

namespace cloudflow\custom_objects
{
	function set_keys_by_query($collection, $query, $key_data, $options)
	{
		return \cloudflow\api_helper::call('custom_objects.set_keys_by_query', array('collection' => $collection, 'query' => $query, 'key_data' => $key_data, 'options' => $options));
	}
}

namespace cloudflow\custom_objects
{
	function set_scope($collection, $id, $scope_id)
	{
		return \cloudflow\api_helper::call('custom_objects.set_scope', array('collection' => $collection, 'id' => $id, 'scope_id' => $scope_id));
	}
}

namespace cloudflow\custom_objects
{
	function update($collection, $data)
	{
		return \cloudflow\api_helper::call('custom_objects.update', array('collection' => $collection, 'data' => $data));
	}
}

namespace cloudflow\custom_objects
{
	function count($collection, $query)
	{
		return \cloudflow\api_helper::call('custom_objects.count', array('collection' => $collection, 'query' => $query));
	}
}

namespace cloudflow\database
{
}

namespace cloudflow\database\collection
{
	function create_index($collection, $index_name, $key, $options)
	{
		return \cloudflow\api_helper::call('database.collection.create_index', array('collection' => $collection, 'index_name' => $index_name, 'key' => $key, 'options' => $options));
	}
}

namespace cloudflow\database\collection
{
	function get_all_names($database)
	{
		return \cloudflow\api_helper::call('database.collection.get_all_names', array('database' => $database));
	}
}

namespace cloudflow\database\document
{
	function count($collection, $query, $options)
	{
		return \cloudflow\api_helper::call('database.document.count', array('collection' => $collection, 'query' => $query, 'options' => $options));
	}
}

namespace cloudflow\database\document
{
	function create($collection, $data)
	{
		return \cloudflow\api_helper::call('database.document.create', array('collection' => $collection, 'data' => $data));
	}
}

namespace cloudflow\database\document
{
	function create_by_url($url, $data)
	{
		return \cloudflow\api_helper::call('database.document.create_by_url', array('url' => $url, 'data' => $data));
	}
}

namespace cloudflow\database\document
{
	function delete($collection, $id)
	{
		return \cloudflow\api_helper::call('database.document.delete', array('collection' => $collection, 'id' => $id));
	}
}

namespace cloudflow\database\document
{
	function delete_multiple($collection, $ids)
	{
		return \cloudflow\api_helper::call('database.document.delete_multiple', array('collection' => $collection, 'ids' => $ids));
	}
}

namespace cloudflow\database\document
{
	function delete_by_query($collection, $query, $options)
	{
		return \cloudflow\api_helper::call('database.document.delete_by_query', array('collection' => $collection, 'query' => $query, 'options' => $options));
	}
}

namespace cloudflow\database\document
{
	function get($collection, $id)
	{
		return \cloudflow\api_helper::call('database.document.get', array('collection' => $collection, 'id' => $id));
	}
}

namespace cloudflow\database\document
{
	function get_by_url($url)
	{
		return \cloudflow\api_helper::call('database.document.get_by_url', array('url' => $url));
	}
}

namespace cloudflow\database\document
{
	function list_all($collection, $query, $fields)
	{
		return \cloudflow\api_helper::call('database.document.list', array('collection' => $collection, 'query' => $query, 'fields' => $fields));
	}
}

namespace cloudflow\database\document
{
	function list_with_options($collection, $query, $order_by, $fields, $options)
	{
		return \cloudflow\api_helper::call('database.document.list_with_options', array('collection' => $collection, 'query' => $query, 'order_by' => $order_by, 'fields' => $fields, 'options' => $options));
	}
}

namespace cloudflow\database\document
{
	function remove_keys($collection, $id, $keys)
	{
		return \cloudflow\api_helper::call('database.document.remove_keys', array('collection' => $collection, 'id' => $id, 'keys' => $keys));
	}
}

namespace cloudflow\database\document
{
	function remove_keys_by_query($collection, $query, $keys, $options)
	{
		return \cloudflow\api_helper::call('database.document.remove_keys_by_query', array('collection' => $collection, 'query' => $query, 'keys' => $keys, 'options' => $options));
	}
}

namespace cloudflow\database\document
{
	function set_keys($collection, $id, $key_data)
	{
		return \cloudflow\api_helper::call('database.document.set_keys', array('collection' => $collection, 'id' => $id, 'key_data' => $key_data));
	}
}

namespace cloudflow\database\document
{
	function set_keys_by_query($collection, $query, $key_data, $options)
	{
		return \cloudflow\api_helper::call('database.document.set_keys_by_query', array('collection' => $collection, 'query' => $query, 'key_data' => $key_data, 'options' => $options));
	}
}

namespace cloudflow\database\document
{
	function update($collection, $data)
	{
		return \cloudflow\api_helper::call('database.document.update', array('collection' => $collection, 'data' => $data));
	}
}

namespace cloudflow\email
{
}

namespace cloudflow\email
{
	function send_mail($email_address, $subject, $body)
	{
		return \cloudflow\api_helper::call('email.send_mail', array('email_address' => $email_address, 'subject' => $subject, 'body' => $body));
	}
}

namespace cloudflow\email
{
	function send_mail_with_attachements($email_address, $subject, $body, $attachments)
	{
		return \cloudflow\api_helper::call('email.send_mail_with_attachements', array('email_address' => $email_address, 'subject' => $subject, 'body' => $body, 'attachments' => $attachments));
	}
}

namespace cloudflow\file
{
}

namespace cloudflow\file
{
	function compare_files_with_options($first_file, $second_file, $options)
	{
		return \cloudflow\api_helper::call('file.compare_files_with_options', array('first_file' => $first_file, 'second_file' => $second_file, 'options' => $options));
	}
}

namespace cloudflow\file
{
	function compare_files($first_file, $second_file)
	{
		return \cloudflow\api_helper::call('file.compare_files', array('first_file' => $first_file, 'second_file' => $second_file));
	}
}

namespace cloudflow\file
{
	function copy_file_with_options($from_file, $to_file_or_folder, $options)
	{
		return \cloudflow\api_helper::call('file.copy_file_with_options', array('from_file' => $from_file, 'to_file_or_folder' => $to_file_or_folder, 'options' => $options));
	}
}

namespace cloudflow\file
{
	function copy_file($from_file, $to_file_or_folder)
	{
		return \cloudflow\api_helper::call('file.copy_file', array('from_file' => $from_file, 'to_file_or_folder' => $to_file_or_folder));
	}
}

namespace cloudflow\file
{
	function copy_file_and_overwrite($from_file, $to_file_or_folder, $overwrite)
	{
		return \cloudflow\api_helper::call('file.copy_file_and_overwrite', array('from_file' => $from_file, 'to_file_or_folder' => $to_file_or_folder, 'overwrite' => $overwrite));
	}
}

namespace cloudflow\file
{
	function copy_file_with_unique_name($from_file, $to_file_or_folder, $unique_name_mode)
	{
		return \cloudflow\api_helper::call('file.copy_file_with_unique_name', array('from_file' => $from_file, 'to_file_or_folder' => $to_file_or_folder, 'unique_name_mode' => $unique_name_mode));
	}
}

namespace cloudflow\file
{
	function copy_folder($from_folder, $to_folder, $options)
	{
		return \cloudflow\api_helper::call('file.copy_folder', array('from_folder' => $from_folder, 'to_folder' => $to_folder, 'options' => $options));
	}
}

namespace cloudflow\file
{
	function create_folder_with_options($inside_folder, $folder_to_create, $options)
	{
		return \cloudflow\api_helper::call('file.create_folder_with_options', array('inside_folder' => $inside_folder, 'folder_to_create' => $folder_to_create, 'options' => $options));
	}
}

namespace cloudflow\file
{
	function create_folder($inside_folder, $folder_to_create)
	{
		return \cloudflow\api_helper::call('file.create_folder', array('inside_folder' => $inside_folder, 'folder_to_create' => $folder_to_create));
	}
}

namespace cloudflow\file
{
	function delete_file_with_options($file, $options)
	{
		return \cloudflow\api_helper::call('file.delete_file_with_options', array('file' => $file, 'options' => $options));
	}
}

namespace cloudflow\file
{
	function delete_file($file)
	{
		return \cloudflow\api_helper::call('file.delete_file', array('file' => $file));
	}
}

namespace cloudflow\file
{
	function delete_folder_with_options($folder, $options)
	{
		return \cloudflow\api_helper::call('file.delete_folder_with_options', array('folder' => $folder, 'options' => $options));
	}
}

namespace cloudflow\file
{
	function delete_folder($folder, $contents_only)
	{
		return \cloudflow\api_helper::call('file.delete_folder', array('folder' => $folder, 'contents_only' => $contents_only));
	}
}

namespace cloudflow\file
{
	function does_exist($file_or_folder)
	{
		return \cloudflow\api_helper::call('file.does_exist', array('file_or_folder' => $file_or_folder));
	}
}

namespace cloudflow\file
{
	function get_file_info($file)
	{
		return \cloudflow\api_helper::call('file.get_file_info', array('file' => $file));
	}
}

namespace cloudflow\file
{
	function get_file_info_from_file($file)
	{
		return \cloudflow\api_helper::call('file.get_file_info_from_file', array('file' => $file));
	}
}

namespace cloudflow\file
{
	function get_predefined_folder($folder_type)
	{
		return \cloudflow\api_helper::call('file.get_predefined_folder', array('folder_type' => $folder_type));
	}
}

namespace cloudflow\file
{
	function list_folder($folder, $options)
	{
		return \cloudflow\api_helper::call('file.list_folder', array('folder' => $folder, 'options' => $options));
	}
}

namespace cloudflow\file
{
	function move_file_with_options($from_file, $to_file_or_folder, $options)
	{
		return \cloudflow\api_helper::call('file.move_file_with_options', array('from_file' => $from_file, 'to_file_or_folder' => $to_file_or_folder, 'options' => $options));
	}
}

namespace cloudflow\file
{
	function move_file($from_file, $to_file_or_folder)
	{
		return \cloudflow\api_helper::call('file.move_file', array('from_file' => $from_file, 'to_file_or_folder' => $to_file_or_folder));
	}
}

namespace cloudflow\file
{
	function move_file_and_overwrite($from_file, $to_file_or_folder, $overwrite)
	{
		return \cloudflow\api_helper::call('file.move_file_and_overwrite', array('from_file' => $from_file, 'to_file_or_folder' => $to_file_or_folder, 'overwrite' => $overwrite));
	}
}

namespace cloudflow\file
{
	function move_file_with_unique_name($from_file, $to_file_or_folder, $unique_name_mode)
	{
		return \cloudflow\api_helper::call('file.move_file_with_unique_name', array('from_file' => $from_file, 'to_file_or_folder' => $to_file_or_folder, 'unique_name_mode' => $unique_name_mode));
	}
}

namespace cloudflow\file
{
	function move_folder($from_folder, $to_folder, $options)
	{
		return \cloudflow\api_helper::call('file.move_folder', array('from_folder' => $from_folder, 'to_folder' => $to_folder, 'options' => $options));
	}
}

namespace cloudflow\file
{
	function move_file_to_trash($url, $options)
	{
		return \cloudflow\api_helper::call('file.move_file_to_trash', array('url' => $url, 'options' => $options));
	}
}

namespace cloudflow\file
{
	function ospath_to_url($ospath, $base_url)
	{
		return \cloudflow\api_helper::call('file.ospath_to_url', array('ospath' => $ospath, 'base_url' => $base_url));
	}
}

namespace cloudflow\file
{
	function read_json_file($url)
	{
		return \cloudflow\api_helper::call('file.read_json_file', array('url' => $url));
	}
}

namespace cloudflow\file\json
{
	function read($url)
	{
		return \cloudflow\api_helper::call('file.json.read', array('url' => $url));
	}
}

namespace cloudflow\file
{
	function rewrite_ospath($ospath, $from_notation, $to_notation)
	{
		return \cloudflow\api_helper::call('file.rewrite_ospath', array('ospath' => $ospath, 'from_notation' => $from_notation, 'to_notation' => $to_notation));
	}
}

namespace cloudflow\file
{
	function set_file_info($file, $file_info)
	{
		return \cloudflow\api_helper::call('file.set_file_info', array('file' => $file, 'file_info' => $file_info));
	}
}

namespace cloudflow\file
{
	function url_to_ospath($url)
	{
		return \cloudflow\api_helper::call('file.url_to_ospath', array('url' => $url));
	}
}

namespace cloudflow\file
{
	function write_json_file($data, $url, $options)
	{
		return \cloudflow\api_helper::call('file.write_json_file', array('data' => $data, 'url' => $url, 'options' => $options));
	}
}

namespace cloudflow\file\json
{
	function write($data, $url, $options)
	{
		return \cloudflow\api_helper::call('file.json.write', array('data' => $data, 'url' => $url, 'options' => $options));
	}
}

namespace cloudflow\file\text
{
	function read($url, $options)
	{
		return \cloudflow\api_helper::call('file.text.read', array('url' => $url, 'options' => $options));
	}
}

namespace cloudflow\file\text
{
	function tail($url, $options)
	{
		return \cloudflow\api_helper::call('file.text.tail', array('url' => $url, 'options' => $options));
	}
}

namespace cloudflow\file\text
{
	function write($text, $url, $options)
	{
		return \cloudflow\api_helper::call('file.text.write', array('text' => $text, 'url' => $url, 'options' => $options));
	}
}

namespace cloudflow\file
{
	function write_string($url, $string)
	{
		return \cloudflow\api_helper::call('file.write_string', array('url' => $url, 'string' => $string));
	}
}

namespace cloudflow\file
{
	function read_string($url)
	{
		return \cloudflow\api_helper::call('file.read_string', array('url' => $url));
	}
}

namespace cloudflow\file
{
	function fileExists($url)
	{
		return \cloudflow\api_helper::call('file.fileExists', array('url' => $url));
	}
}

namespace cloudflow\file
{
	function read_json_from_url($url)
	{
		return \cloudflow\api_helper::call('file.read_json_from_url', array('url' => $url));
	}
}

namespace cloudflow\folder
{
}

namespace cloudflow\folder
{
	function get($id)
	{
		return \cloudflow\api_helper::call('folder.get', array('id' => $id));
	}
}

namespace cloudflow\folder
{
	function add_tag($folder, $tag)
	{
		return \cloudflow\api_helper::call('folder.add_tag', array('folder' => $folder, 'tag' => $tag));
	}
}

namespace cloudflow\folder
{
	function get_tags($folder)
	{
		return \cloudflow\api_helper::call('folder.get_tags', array('folder' => $folder));
	}
}

namespace cloudflow\folder
{
	function has_all_tags($folder, $tags)
	{
		return \cloudflow\api_helper::call('folder.has_all_tags', array('folder' => $folder, 'tags' => $tags));
	}
}

namespace cloudflow\folder
{
	function has_at_least_one_tag($folder, $tags)
	{
		return \cloudflow\api_helper::call('folder.has_at_least_one_tag', array('folder' => $folder, 'tags' => $tags));
	}
}

namespace cloudflow\folder
{
	function has_tag($folder, $tag)
	{
		return \cloudflow\api_helper::call('folder.has_tag', array('folder' => $folder, 'tag' => $tag));
	}
}

namespace cloudflow\folder
{
	function list_all($query, $fields)
	{
		return \cloudflow\api_helper::call('folder.list', array('query' => $query, 'fields' => $fields));
	}
}

namespace cloudflow\folder
{
	function list_with_options($query, $order_by, $fields, $options)
	{
		return \cloudflow\api_helper::call('folder.list_with_options', array('query' => $query, 'order_by' => $order_by, 'fields' => $fields, 'options' => $options));
	}
}

namespace cloudflow\folder
{
	function list_with_tag_query($query, $tag_query, $tag_mode, $fields)
	{
		return \cloudflow\api_helper::call('folder.list_with_tag_query', array('query' => $query, 'tag_query' => $tag_query, 'tag_mode' => $tag_mode, 'fields' => $fields));
	}
}

namespace cloudflow\folder
{
	function list_with_tag_query_and_options($query, $tag_query, $tag_mode, $order_by, $fields, $options)
	{
		return \cloudflow\api_helper::call('folder.list_with_tag_query_and_options', array('query' => $query, 'tag_query' => $tag_query, 'tag_mode' => $tag_mode, 'order_by' => $order_by, 'fields' => $fields, 'options' => $options));
	}
}

namespace cloudflow\folder
{
	function remove_tag($folder, $tag)
	{
		return \cloudflow\api_helper::call('folder.remove_tag', array('folder' => $folder, 'tag' => $tag));
	}
}

namespace cloudflow\logging
{
}

namespace cloudflow\logging\trace
{
	function is_enabled_for($context, $level)
	{
		return \cloudflow\api_helper::call('logging.trace.is_enabled_for', array('context' => $context, 'level' => $level));
	}
}

namespace cloudflow\logging\trace
{
	function log($context, $level, $message)
	{
		return \cloudflow\api_helper::call('logging.trace.log', array('context' => $context, 'level' => $level, 'message' => $message));
	}
}

namespace cloudflow\network
{
}

namespace cloudflow\network
{
	function download_to_file($url, $file)
	{
		return \cloudflow\api_helper::call('network.download_to_file', array('url' => $url, 'file' => $file));
	}
}

namespace cloudflow\network
{
	function upload_file($file, $url)
	{
		return \cloudflow\api_helper::call('network.upload_file', array('file' => $file, 'url' => $url));
	}
}

namespace cloudflow\network
{
	function upload_file_with_authentication($file, $url, $username, $password)
	{
		return \cloudflow\api_helper::call('network.upload_file_with_authentication', array('file' => $file, 'url' => $url, 'username' => $username, 'password' => $password));
	}
}

namespace cloudflow\network
{
	function call_rest($http_method, $url, $content_type, $request_data)
	{
		return \cloudflow\api_helper::call('network.call_rest', array('http_method' => $http_method, 'url' => $url, 'content_type' => $content_type, 'request_data' => $request_data));
	}
}

namespace cloudflow\network
{
	function call_rest_with_options($http_method, $url, $content_type, $request_data, $options)
	{
		return \cloudflow\api_helper::call('network.call_rest_with_options', array('http_method' => $http_method, 'url' => $url, 'content_type' => $content_type, 'request_data' => $request_data, 'options' => $options));
	}
}

namespace cloudflow\network
{
	function call_soap($url, $name, $parameters)
	{
		return \cloudflow\api_helper::call('network.call_soap', array('url' => $url, 'name' => $name, 'parameters' => $parameters));
	}
}

namespace cloudflow\network
{
	function call_soap_with_local_wsdl($url, $name, $parameters, $wsdl_url)
	{
		return \cloudflow\api_helper::call('network.call_soap_with_local_wsdl', array('url' => $url, 'name' => $name, 'parameters' => $parameters, 'wsdl_url' => $wsdl_url));
	}
}

namespace cloudflow\network
{
	function call_soap_with_options($url, $name, $parameters, $options)
	{
		return \cloudflow\api_helper::call('network.call_soap_with_options', array('url' => $url, 'name' => $name, 'parameters' => $parameters, 'options' => $options));
	}
}

namespace cloudflow\output_device
{
}

namespace cloudflow\output_device
{
	function create($data)
	{
		return \cloudflow\api_helper::call('output_device.create', array('data' => $data));
	}
}

namespace cloudflow\output_device
{
	function delete($id)
	{
		return \cloudflow\api_helper::call('output_device.delete', array('id' => $id));
	}
}

namespace cloudflow\output_device
{
	function delete_multiple($ids)
	{
		return \cloudflow\api_helper::call('output_device.delete_multiple', array('ids' => $ids));
	}
}

namespace cloudflow\output_device
{
	function delete_by_query($query, $options)
	{
		return \cloudflow\api_helper::call('output_device.delete_by_query', array('query' => $query, 'options' => $options));
	}
}

namespace cloudflow\output_device
{
	function get($id)
	{
		return \cloudflow\api_helper::call('output_device.get', array('id' => $id));
	}
}

namespace cloudflow\output_device
{
	function list_all($query, $fields)
	{
		return \cloudflow\api_helper::call('output_device.list', array('query' => $query, 'fields' => $fields));
	}
}

namespace cloudflow\output_device
{
	function list_with_options($query, $order_by, $fields, $options)
	{
		return \cloudflow\api_helper::call('output_device.list_with_options', array('query' => $query, 'order_by' => $order_by, 'fields' => $fields, 'options' => $options));
	}
}

namespace cloudflow\output_device
{
	function update($data)
	{
		return \cloudflow\api_helper::call('output_device.update', array('data' => $data));
	}
}

namespace cloudflow\pdf
{
}

namespace cloudflow\pdf
{
	function delete_pages($url, $pages)
	{
		return \cloudflow\api_helper::call('pdf.delete_pages', array('url' => $url, 'pages' => $pages));
	}
}

namespace cloudflow\pdf
{
	function down_sample($pdf, $downsampled, $options)
	{
		return \cloudflow\api_helper::call('pdf.down_sample', array('pdf' => $pdf, 'downsampled' => $downsampled, 'options' => $options));
	}
}

namespace cloudflow\pdf
{
	function join_pages($files, $target_folder, $options)
	{
		return \cloudflow\api_helper::call('pdf.join_pages', array('files' => $files, 'target_folder' => $target_folder, 'options' => $options));
	}
}

namespace cloudflow\pdf
{
	function optimize_for_rip($pdf, $optimized)
	{
		return \cloudflow\api_helper::call('pdf.optimize_for_rip', array('pdf' => $pdf, 'optimized' => $optimized));
	}
}

namespace cloudflow\pdf
{
	function split_pages($url, $target_folder, $options)
	{
		return \cloudflow\api_helper::call('pdf.split_pages', array('url' => $url, 'target_folder' => $target_folder, 'options' => $options));
	}
}

namespace cloudflow\pdf
{
	function update_4pro_file($file, $options)
	{
		return \cloudflow\api_helper::call('pdf.update_4pro_file', array('file' => $file, 'options' => $options));
	}
}

namespace cloudflow\pdf
{
	function pdf_validate($url)
	{
		return \cloudflow\api_helper::call('pdf.pdf_validate', array('url' => $url));
	}
}

namespace cloudflow\pdf
{
	function save_rasterized_to_file($input_url, $rasterized_url, $options)
	{
		return \cloudflow\api_helper::call('pdf.save_rasterized_to_file', array('input_url' => $input_url, 'rasterized_url' => $rasterized_url, 'options' => $options));
	}
}

namespace cloudflow\preferences
{
}

namespace cloudflow\preferences
{
	function get_for_current_user($application_id, $sub_key)
	{
		return \cloudflow\api_helper::call('preferences.get_for_current_user', array('application_id' => $application_id, 'sub_key' => $sub_key));
	}
}

namespace cloudflow\preferences
{
	function get_for_realm($realm_type, $realm_value, $application_id, $sub_key)
	{
		return \cloudflow\api_helper::call('preferences.get_for_realm', array('realm_type' => $realm_type, 'realm_value' => $realm_value, 'application_id' => $application_id, 'sub_key' => $sub_key));
	}
}

namespace cloudflow\preferences
{
	function save_for_current_user($preferences, $application_id, $sub_key)
	{
		return \cloudflow\api_helper::call('preferences.save_for_current_user', array('preferences' => $preferences, 'application_id' => $application_id, 'sub_key' => $sub_key));
	}
}

namespace cloudflow\preferences
{
	function save_for_realm($preferences, $realm_type, $realm_value, $application_id, $sub_key)
	{
		return \cloudflow\api_helper::call('preferences.save_for_realm', array('preferences' => $preferences, 'realm_type' => $realm_type, 'realm_value' => $realm_value, 'application_id' => $application_id, 'sub_key' => $sub_key));
	}
}

namespace cloudflow\preprocess
{
}

namespace cloudflow\preprocess
{
	function file($url)
	{
		return \cloudflow\api_helper::call('preprocess.file', array('url' => $url));
	}
}

namespace cloudflow\printer
{
}

namespace cloudflow\printer
{
	function do_print($printer_name, $file, $options)
	{
		return \cloudflow\api_helper::call('printer.print', array('printer_name' => $printer_name, 'file' => $file, 'options' => $options));
	}
}

namespace cloudflow\printer
{
	function print_test_page($printer_name, $test_type, $options)
	{
		return \cloudflow\api_helper::call('printer.print_test_page', array('printer_name' => $printer_name, 'test_type' => $test_type, 'options' => $options));
	}
}

namespace cloudflow\request
{
}

namespace cloudflow\request
{
	function config($name)
	{
		return \cloudflow\api_helper::call('request.config', array('name' => $name));
	}
}

namespace cloudflow\request
{
	function metadata($url, $sub)
	{
		return \cloudflow\api_helper::call('request.metadata', array('url' => $url, 'sub' => $sub));
	}
}

namespace cloudflow\request
{
	function requiredversion()
	{
		return \cloudflow\api_helper::call('request.requiredversion', array());
	}
}

namespace cloudflow\request
{
	function show_logs($parameters)
	{
		return \cloudflow\api_helper::call('request.show_logs', array('parameters' => $parameters));
	}
}

namespace cloudflow\request
{
	function store_config($name, $data)
	{
		return \cloudflow\api_helper::call('request.store_config', array('name' => $name, 'data' => $data));
	}
}

namespace cloudflow\resource
{
}

namespace cloudflow\resource
{
	function download($url)
	{
		return \cloudflow\api_helper::call('resource.download', array('url' => $url));
	}
}

namespace cloudflow\resource
{
	function enumerate($type)
	{
		return \cloudflow\api_helper::call('resource.enumerate', array('type' => $type));
	}
}

namespace cloudflow\rss
{
}

namespace cloudflow\rss
{
	function get_pending_approvals_url()
	{
		return \cloudflow\api_helper::call('rss.get_pending_approvals_url', array());
	}
}

namespace cloudflow\subProcess
{
}

namespace cloudflow\subProcess
{
	function call_with_options($command, $arguments, $options)
	{
		return \cloudflow\api_helper::call('subProcess.call_with_options', array('command' => $command, 'arguments' => $arguments, 'options' => $options));
	}
}

namespace cloudflow\subProcess
{
	function call($command, $arguments, $osList, $hostList)
	{
		return \cloudflow\api_helper::call('subProcess.call', array('command' => $command, 'arguments' => $arguments, 'osList' => $osList, 'hostList' => $hostList));
	}
}

namespace cloudflow\tag
{
}

namespace cloudflow\tag
{
	function create($data)
	{
		return \cloudflow\api_helper::call('tag.create', array('data' => $data));
	}
}

namespace cloudflow\tag
{
	function delete($id)
	{
		return \cloudflow\api_helper::call('tag.delete', array('id' => $id));
	}
}

namespace cloudflow\tag
{
	function delete_multiple($ids)
	{
		return \cloudflow\api_helper::call('tag.delete_multiple', array('ids' => $ids));
	}
}

namespace cloudflow\tag
{
	function delete_by_query($query, $options)
	{
		return \cloudflow\api_helper::call('tag.delete_by_query', array('query' => $query, 'options' => $options));
	}
}

namespace cloudflow\tag
{
	function get($id)
	{
		return \cloudflow\api_helper::call('tag.get', array('id' => $id));
	}
}

namespace cloudflow\tag
{
	function list_all($query, $fields)
	{
		return \cloudflow\api_helper::call('tag.list', array('query' => $query, 'fields' => $fields));
	}
}

namespace cloudflow\tag
{
	function list_with_options($query, $order_by, $fields, $options)
	{
		return \cloudflow\api_helper::call('tag.list_with_options', array('query' => $query, 'order_by' => $order_by, 'fields' => $fields, 'options' => $options));
	}
}

namespace cloudflow\tag
{
	function get_all_names()
	{
		return \cloudflow\api_helper::call('tag.get_all_names', array());
	}
}

namespace cloudflow\users
{
}

namespace cloudflow\users
{
	function create($data)
	{
		return \cloudflow\api_helper::call('users.create', array('data' => $data));
	}
}

namespace cloudflow\users
{
	function change_password($user_id, $old_password, $new_password)
	{
		return \cloudflow\api_helper::call('users.change_password', array('user_id' => $user_id, 'old_password' => $old_password, 'new_password' => $new_password));
	}
}

namespace cloudflow\users
{
	function delete($id)
	{
		return \cloudflow\api_helper::call('users.delete', array('id' => $id));
	}
}

namespace cloudflow\users
{
	function delete_multiple($ids)
	{
		return \cloudflow\api_helper::call('users.delete_multiple', array('ids' => $ids));
	}
}

namespace cloudflow\users
{
	function delete_by_query($query, $options)
	{
		return \cloudflow\api_helper::call('users.delete_by_query', array('query' => $query, 'options' => $options));
	}
}

namespace cloudflow\users
{
	function get($id)
	{
		return \cloudflow\api_helper::call('users.get', array('id' => $id));
	}
}

namespace cloudflow\users
{
	function list_all($query, $fields)
	{
		return \cloudflow\api_helper::call('users.list', array('query' => $query, 'fields' => $fields));
	}
}

namespace cloudflow\users
{
	function list_with_options($query, $order_by, $fields, $options)
	{
		return \cloudflow\api_helper::call('users.list_with_options', array('query' => $query, 'order_by' => $order_by, 'fields' => $fields, 'options' => $options));
	}
}

namespace cloudflow\users
{
	function update($data)
	{
		return \cloudflow\api_helper::call('users.update', array('data' => $data));
	}
}

namespace cloudflow\users
{
	function set_keys($id, $key_data)
	{
		return \cloudflow\api_helper::call('users.set_keys', array('id' => $id, 'key_data' => $key_data));
	}
}

namespace cloudflow\users
{
	function get_all_scopes_for_user($user_name)
	{
		return \cloudflow\api_helper::call('users.get_all_scopes_for_user', array('user_name' => $user_name));
	}
}

namespace cloudflow\users
{
	function get_by_user_name($username)
	{
		return \cloudflow\api_helper::call('users.get_by_user_name', array('username' => $username));
	}
}

namespace cloudflow\users
{
	function get_by_email($email)
	{
		return \cloudflow\api_helper::call('users.get_by_email', array('email' => $email));
	}
}

namespace cloudflow\users
{
	function get_contact_by_email($email)
	{
		return \cloudflow\api_helper::call('users.get_contact_by_email', array('email' => $email));
	}
}

namespace cloudflow\users
{
	function get_permissions($user_id)
	{
		return \cloudflow\api_helper::call('users.get_permissions', array('user_id' => $user_id));
	}
}

namespace cloudflow\users
{
	function is_admin($user_id)
	{
		return \cloudflow\api_helper::call('users.is_admin', array('user_id' => $user_id));
	}
}

namespace cloudflow\users
{
	function add_permission($user_id, $permissions)
	{
		return \cloudflow\api_helper::call('users.add_permission', array('user_id' => $user_id, 'permissions' => $permissions));
	}
}

namespace cloudflow\users
{
	function remove_permission($user_id, $permissions)
	{
		return \cloudflow\api_helper::call('users.remove_permission', array('user_id' => $user_id, 'permissions' => $permissions));
	}
}

namespace cloudflow\users
{
	function get_all_permissions()
	{
		return \cloudflow\api_helper::call('users.get_all_permissions', array());
	}
}

namespace cloudflow\users
{
	function add_contact($email, $fullname, $scope, $attributes)
	{
		return \cloudflow\api_helper::call('users.add_contact', array('email' => $email, 'fullname' => $fullname, 'scope' => $scope, 'attributes' => $attributes));
	}
}

namespace cloudflow\users
{
	function add_user($username, $userpass, $fullname, $email, $scope)
	{
		return \cloudflow\api_helper::call('users.add_user', array('username' => $username, 'userpass' => $userpass, 'fullname' => $fullname, 'email' => $email, 'scope' => $scope));
	}
}

namespace cloudflow\users
{
	function get_contact_by_id($contact_id)
	{
		return \cloudflow\api_helper::call('users.get_contact_by_id', array('contact_id' => $contact_id));
	}
}

namespace cloudflow\users
{
	function get_user_by_username($username)
	{
		return \cloudflow\api_helper::call('users.get_user_by_username', array('username' => $username));
	}
}

namespace cloudflow\users
{
	function list_contacts()
	{
		return \cloudflow\api_helper::call('users.list_contacts', array());
	}
}

namespace cloudflow\users
{
	function update_contact($contact_id, $email, $fullname, $scope, $attributes)
	{
		return \cloudflow\api_helper::call('users.update_contact', array('contact_id' => $contact_id, 'email' => $email, 'fullname' => $fullname, 'scope' => $scope, 'attributes' => $attributes));
	}
}

namespace cloudflow\users
{
	function remove_contact($contact_id)
	{
		return \cloudflow\api_helper::call('users.remove_contact', array('contact_id' => $contact_id));
	}
}

namespace cloudflow\users
{
	function list_users()
	{
		return \cloudflow\api_helper::call('users.list_users', array());
	}
}

namespace cloudflow\users
{
	function update_user($user_id, $username, $userpass, $fullname, $email, $scope, $add_permissions, $remove_permissions)
	{
		return \cloudflow\api_helper::call('users.update_user', array('user_id' => $user_id, 'username' => $username, 'userpass' => $userpass, 'fullname' => $fullname, 'email' => $email, 'scope' => $scope, 'add_permissions' => $add_permissions, 'remove_permissions' => $remove_permissions));
	}
}

namespace cloudflow\users
{
	function remove_user($user_id)
	{
		return \cloudflow\api_helper::call('users.remove_user', array('user_id' => $user_id));
	}
}

namespace cloudflow\users
{
	function get_user_id($username)
	{
		return \cloudflow\api_helper::call('users.get_user_id', array('username' => $username));
	}
}

namespace cloudflow\license
{
}

namespace cloudflow\license
{
	function activate($workserver)
	{
		return \cloudflow\api_helper::call('license.activate', array('workserver' => $workserver));
	}
}

namespace cloudflow\license
{
	function download_new($customer_code, $serial)
	{
		return \cloudflow\api_helper::call('license.download_new', array('customer_code' => $customer_code, 'serial' => $serial));
	}
}

namespace cloudflow\license
{
	function get()
	{
		return \cloudflow\api_helper::call('license.get', array());
	}
}

namespace cloudflow\license
{
	function get_license($options)
	{
		return \cloudflow\api_helper::call('license.get_license', array('options' => $options));
	}
}

namespace cloudflow\license
{
	function get_status()
	{
		return \cloudflow\api_helper::call('license.get_status', array());
	}
}

namespace cloudflow\license
{
	function install($customer_code, $serial, $license)
	{
		return \cloudflow\api_helper::call('license.install', array('customer_code' => $customer_code, 'serial' => $serial, 'license' => $license));
	}
}

namespace cloudflow\license
{
	function reset()
	{
		return \cloudflow\api_helper::call('license.reset', array());
	}
}

namespace cloudflow\license
{
	function review($sender_site, $signature)
	{
		return \cloudflow\api_helper::call('license.review', array('sender_site' => $sender_site, 'signature' => $signature));
	}
}

namespace cloudflow\license
{
	function sync($distribution, $sender_site, $signature, $timestamp)
	{
		return \cloudflow\api_helper::call('license.sync', array('distribution' => $distribution, 'sender_site' => $sender_site, 'signature' => $signature, 'timestamp' => $timestamp));
	}
}

namespace cloudflow\license
{
	function update()
	{
		return \cloudflow\api_helper::call('license.update', array());
	}
}

namespace cloudflow\metadata
{
}

namespace cloudflow\metadata
{
	function get_from_asset_with_options($file, $options)
	{
		return \cloudflow\api_helper::call('metadata.get_from_asset_with_options', array('file' => $file, 'options' => $options));
	}
}

namespace cloudflow\metadata
{
	function get_from_asset($file)
	{
		return \cloudflow\api_helper::call('metadata.get_from_asset', array('file' => $file));
	}
}

namespace cloudflow\metadata
{
	function get_from_file_with_options($file, $options)
	{
		return \cloudflow\api_helper::call('metadata.get_from_file_with_options', array('file' => $file, 'options' => $options));
	}
}

namespace cloudflow\metadata
{
	function get_from_file($file)
	{
		return \cloudflow\api_helper::call('metadata.get_from_file', array('file' => $file));
	}
}

namespace cloudflow\metadata
{
	function get_metadata($file)
	{
		return \cloudflow\api_helper::call('metadata.get_metadata', array('file' => $file));
	}
}

namespace cloudflow\metadata
{
	function get_preview($file, $page, $size)
	{
		return \cloudflow\api_helper::call('metadata.get_preview', array('file' => $file, 'page' => $page, 'size' => $size));
	}
}

namespace cloudflow\metadata
{
	function get_preview_with_options($file, $options)
	{
		return \cloudflow\api_helper::call('metadata.get_preview_with_options', array('file' => $file, 'options' => $options));
	}
}

namespace cloudflow\metadata
{
	function get_thumbnail_with_options($file, $page, $options)
	{
		return \cloudflow\api_helper::call('metadata.get_thumbnail_with_options', array('file' => $file, 'page' => $page, 'options' => $options));
	}
}

namespace cloudflow\metadata
{
	function get_thumbnail($file, $page)
	{
		return \cloudflow\api_helper::call('metadata.get_thumbnail', array('file' => $file, 'page' => $page));
	}
}

namespace cloudflow\metadata
{
	function save_preview_to_file($url, $page, $preview_url, $document_type, $size, $overwrite)
	{
		return \cloudflow\api_helper::call('metadata.save_preview_to_file', array('url' => $url, 'page' => $page, 'preview_url' => $preview_url, 'document_type' => $document_type, 'size' => $size, 'overwrite' => $overwrite));
	}
}

namespace cloudflow\metadata
{
	function save_preview_to_file_with_options($url, $preview_url, $options)
	{
		return \cloudflow\api_helper::call('metadata.save_preview_to_file_with_options', array('url' => $url, 'preview_url' => $preview_url, 'options' => $options));
	}
}

namespace cloudflow\metadata
{
	function save_thumbnail_to_file($url, $page, $thumbnail_url, $document_type, $overwrite)
	{
		return \cloudflow\api_helper::call('metadata.save_thumbnail_to_file', array('url' => $url, 'page' => $page, 'thumbnail_url' => $thumbnail_url, 'document_type' => $document_type, 'overwrite' => $overwrite));
	}
}

namespace cloudflow\metadata
{
	function set_in_asset($file, $meta_data)
	{
		return \cloudflow\api_helper::call('metadata.set_in_asset', array('file' => $file, 'meta_data' => $meta_data));
	}
}

namespace cloudflow\xmp
{
}

namespace cloudflow\xmp
{
	function update($file_url, $updates, $options)
	{
		return \cloudflow\api_helper::call('xmp.update', array('file_url' => $file_url, 'updates' => $updates, 'options' => $options));
	}
}

namespace cloudflow\proofscope
{
}

namespace cloudflow\proofscope
{
	function calculate_graphic_difference_offset($view, $a_x, $a_y, $b_x, $b_y, $options)
	{
		return \cloudflow\api_helper::call('proofscope.calculate_graphic_difference_offset', array('view' => $view, 'a_x' => $a_x, 'a_y' => $a_y, 'b_x' => $b_x, 'b_y' => $b_y, 'options' => $options));
	}
}

namespace cloudflow\proofscope
{
	function complete_view($view, $options)
	{
		return \cloudflow\api_helper::call('proofscope.complete_view', array('view' => $view, 'options' => $options));
	}
}

namespace cloudflow\proofscope
{
	function create_approve_file_url($host_url, $approval_id, $participant_email)
	{
		return \cloudflow\api_helper::call('proofscope.create_approve_file_url', array('host_url' => $host_url, 'approval_id' => $approval_id, 'participant_email' => $participant_email));
	}
}

namespace cloudflow\proofscope
{
	function create_approve_file_url_for_pending_approval($host_url, $file_url, $participant_email)
	{
		return \cloudflow\api_helper::call('proofscope.create_approve_file_url_for_pending_approval', array('host_url' => $host_url, 'file_url' => $file_url, 'participant_email' => $participant_email));
	}
}

namespace cloudflow\proofscope
{
	function create_approve_file_url_with_options($host_url, $approval_id, $participant_email, $options)
	{
		return \cloudflow\api_helper::call('proofscope.create_approve_file_url_with_options', array('host_url' => $host_url, 'approval_id' => $approval_id, 'participant_email' => $participant_email, 'options' => $options));
	}
}

namespace cloudflow\proofscope
{
	function create_approve_file_url_for_pending_approval_with_options($host_url, $file_url, $participant_email, $options)
	{
		return \cloudflow\api_helper::call('proofscope.create_approve_file_url_for_pending_approval_with_options', array('host_url' => $host_url, 'file_url' => $file_url, 'participant_email' => $participant_email, 'options' => $options));
	}
}

namespace cloudflow\proofscope
{
	function create_approve_folder_as_versions_url($host_url, $folder_url, $approval_id, $participant_email)
	{
		return \cloudflow\api_helper::call('proofscope.create_approve_folder_as_versions_url', array('host_url' => $host_url, 'folder_url' => $folder_url, 'approval_id' => $approval_id, 'participant_email' => $participant_email));
	}
}

namespace cloudflow\proofscope
{
	function create_approve_folder_as_versions_url_for_pending_approval($host_url, $folder_url, $participant_email)
	{
		return \cloudflow\api_helper::call('proofscope.create_approve_folder_as_versions_url_for_pending_approval', array('host_url' => $host_url, 'folder_url' => $folder_url, 'participant_email' => $participant_email));
	}
}

namespace cloudflow\proofscope
{
	function create_approve_folder_as_versions_url_with_options($host_url, $folder_url, $approval_id, $participant_email, $options)
	{
		return \cloudflow\api_helper::call('proofscope.create_approve_folder_as_versions_url_with_options', array('host_url' => $host_url, 'folder_url' => $folder_url, 'approval_id' => $approval_id, 'participant_email' => $participant_email, 'options' => $options));
	}
}

namespace cloudflow\proofscope
{
	function create_approve_folder_as_versions_url_for_pending_approval_with_options($host_url, $folder_url, $participant_email, $options)
	{
		return \cloudflow\api_helper::call('proofscope.create_approve_folder_as_versions_url_for_pending_approval_with_options', array('host_url' => $host_url, 'folder_url' => $folder_url, 'participant_email' => $participant_email, 'options' => $options));
	}
}

namespace cloudflow\proofscope
{
	function create_approve_versions_url($host_url, $file_urls, $approval_id, $participant_email)
	{
		return \cloudflow\api_helper::call('proofscope.create_approve_versions_url', array('host_url' => $host_url, 'file_urls' => $file_urls, 'approval_id' => $approval_id, 'participant_email' => $participant_email));
	}
}

namespace cloudflow\proofscope
{
	function create_approve_versions_url_for_pending_approval($host_url, $file_urls, $participant_email)
	{
		return \cloudflow\api_helper::call('proofscope.create_approve_versions_url_for_pending_approval', array('host_url' => $host_url, 'file_urls' => $file_urls, 'participant_email' => $participant_email));
	}
}

namespace cloudflow\proofscope
{
	function create_approve_versions_url_with_options($host_url, $file_urls, $approval_id, $participant_email, $options)
	{
		return \cloudflow\api_helper::call('proofscope.create_approve_versions_url_with_options', array('host_url' => $host_url, 'file_urls' => $file_urls, 'approval_id' => $approval_id, 'participant_email' => $participant_email, 'options' => $options));
	}
}

namespace cloudflow\proofscope
{
	function create_approve_versions_url_for_pending_approval_with_options($host_url, $file_urls, $participant_email, $options)
	{
		return \cloudflow\api_helper::call('proofscope.create_approve_versions_url_for_pending_approval_with_options', array('host_url' => $host_url, 'file_urls' => $file_urls, 'participant_email' => $participant_email, 'options' => $options));
	}
}

namespace cloudflow\proofscope
{
	function create_view_file_difference_url($host_url, $file_url, $diff_url)
	{
		return \cloudflow\api_helper::call('proofscope.create_view_file_difference_url', array('host_url' => $host_url, 'file_url' => $file_url, 'diff_url' => $diff_url));
	}
}

namespace cloudflow\proofscope
{
	function create_view_file_difference_url_with_options($host_url, $file_url, $diff_url, $options)
	{
		return \cloudflow\api_helper::call('proofscope.create_view_file_difference_url_with_options', array('host_url' => $host_url, 'file_url' => $file_url, 'diff_url' => $diff_url, 'options' => $options));
	}
}

namespace cloudflow\proofscope
{
	function create_view_file_url($host_url, $file_url)
	{
		return \cloudflow\api_helper::call('proofscope.create_view_file_url', array('host_url' => $host_url, 'file_url' => $file_url));
	}
}

namespace cloudflow\proofscope
{
	function create_view_file_url_with_options($host_url, $file_url, $options)
	{
		return \cloudflow\api_helper::call('proofscope.create_view_file_url_with_options', array('host_url' => $host_url, 'file_url' => $file_url, 'options' => $options));
	}
}

namespace cloudflow\proofscope
{
	function create_view_folder_as_versions_url($host_url, $folder_url)
	{
		return \cloudflow\api_helper::call('proofscope.create_view_folder_as_versions_url', array('host_url' => $host_url, 'folder_url' => $folder_url));
	}
}

namespace cloudflow\proofscope
{
	function create_view_folder_as_versions_url_with_options($host_url, $folder_url, $options)
	{
		return \cloudflow\api_helper::call('proofscope.create_view_folder_as_versions_url_with_options', array('host_url' => $host_url, 'folder_url' => $folder_url, 'options' => $options));
	}
}

namespace cloudflow\proofscope
{
	function create_view_versions_url($host_url, $file_urls)
	{
		return \cloudflow\api_helper::call('proofscope.create_view_versions_url', array('host_url' => $host_url, 'file_urls' => $file_urls));
	}
}

namespace cloudflow\proofscope
{
	function create_view_versions_url_with_options($host_url, $file_urls, $options)
	{
		return \cloudflow\api_helper::call('proofscope.create_view_versions_url_with_options', array('host_url' => $host_url, 'file_urls' => $file_urls, 'options' => $options));
	}
}

namespace cloudflow\proofscope
{
	function get_3d_controller_data($asset_id)
	{
		return \cloudflow\api_helper::call('proofscope.get_3d_controller_data', array('asset_id' => $asset_id));
	}
}

namespace cloudflow\proofscope
{
	function get_3d_render_status($asset_id)
	{
		return \cloudflow\api_helper::call('proofscope.get_3d_render_status', array('asset_id' => $asset_id));
	}
}

namespace cloudflow\proofscope
{
	function get_generate_text_layer_status_by_view($view)
	{
		return \cloudflow\api_helper::call('proofscope.get_generate_text_layer_status_by_view', array('view' => $view));
	}
}

namespace cloudflow\proofscope
{
	function get_graphic_barcode($view, $a_x, $a_y, $b_x, $b_y, $options)
	{
		return \cloudflow\api_helper::call('proofscope.get_graphic_barcode', array('view' => $view, 'a_x' => $a_x, 'a_y' => $a_y, 'b_x' => $b_x, 'b_y' => $b_y, 'options' => $options));
	}
}

namespace cloudflow\proofscope
{
	function get_graphic_halftone($view, $a_x, $a_y, $b_x, $b_y, $options)
	{
		return \cloudflow\api_helper::call('proofscope.get_graphic_halftone', array('view' => $view, 'a_x' => $a_x, 'a_y' => $a_y, 'b_x' => $b_x, 'b_y' => $b_y, 'options' => $options));
	}
}

namespace cloudflow\proofscope
{
	function get_graphic_sample($view, $x, $y, $options)
	{
		return \cloudflow\api_helper::call('proofscope.get_graphic_sample', array('view' => $view, 'x' => $x, 'y' => $y, 'options' => $options));
	}
}

namespace cloudflow\proofscope
{
	function get_graphic_text_layer($view, $options)
	{
		return \cloudflow\api_helper::call('proofscope.get_graphic_text_layer', array('view' => $view, 'options' => $options));
	}
}

namespace cloudflow\proofscope
{
	function get_render_status_by_url($url)
	{
		return \cloudflow\api_helper::call('proofscope.get_render_status_by_url', array('url' => $url));
	}
}

namespace cloudflow\proofscope
{
	function get_render_status_by_view($view)
	{
		return \cloudflow\api_helper::call('proofscope.get_render_status_by_view', array('view' => $view));
	}
}

namespace cloudflow\proofscope
{
	function get_view_info($query)
	{
		return \cloudflow\api_helper::call('proofscope.get_view_info', array('query' => $query));
	}
}

namespace cloudflow\proofscope
{
	function request_render_by_url($url)
	{
		return \cloudflow\api_helper::call('proofscope.request_render_by_url', array('url' => $url));
	}
}

namespace cloudflow\proofscope
{
	function render($asset_url)
	{
		return \cloudflow\api_helper::call('proofscope.render', array('asset_url' => $asset_url));
	}
}

namespace cloudflow\proofscope
{
	function request_3d_render($asset_id)
	{
		return \cloudflow\api_helper::call('proofscope.request_3d_render', array('asset_id' => $asset_id));
	}
}

namespace cloudflow\proofscope
{
	function request_3d_render_by_url($url)
	{
		return \cloudflow\api_helper::call('proofscope.request_3d_render_by_url', array('url' => $url));
	}
}

namespace cloudflow\proofscope
{
	function request_text_layer_generation_by_view($view)
	{
		return \cloudflow\api_helper::call('proofscope.request_text_layer_generation_by_view', array('view' => $view));
	}
}

namespace cloudflow\proofscope
{
	function request_text_layer_generation_by_url($url)
	{
		return \cloudflow\api_helper::call('proofscope.request_text_layer_generation_by_url', array('url' => $url));
	}
}

namespace cloudflow\proofscope
{
	function request_rerender_by_url($url)
	{
		return \cloudflow\api_helper::call('proofscope.request_rerender_by_url', array('url' => $url));
	}
}

namespace cloudflow\proofscope
{
	function request_render_by_view($view)
	{
		return \cloudflow\api_helper::call('proofscope.request_render_by_view', array('view' => $view));
	}
}

namespace cloudflow\proofscope
{
	function save_rasterized_view_to_file($view, $rasterized_url, $options)
	{
		return \cloudflow\api_helper::call('proofscope.save_rasterized_view_to_file', array('view' => $view, 'rasterized_url' => $rasterized_url, 'options' => $options));
	}
}

namespace cloudflow\proofscope
{
	function save_updated_view($view, $asset_id, $view_id)
	{
		return \cloudflow\api_helper::call('proofscope.save_updated_view', array('view' => $view, 'asset_id' => $asset_id, 'view_id' => $view_id));
	}
}

namespace cloudflow\proofscope
{
	function save_view($view, $asset_id)
	{
		return \cloudflow\api_helper::call('proofscope.save_view', array('view' => $view, 'asset_id' => $asset_id));
	}
}

namespace cloudflow\proofscope
{
	function add_comment($view, $note_id, $comment, $options)
	{
		return \cloudflow\api_helper::call('proofscope.add_comment', array('view' => $view, 'note_id' => $note_id, 'comment' => $comment, 'options' => $options));
	}
}

namespace cloudflow\proofscope
{
	function add_note($view, $root_view, $note, $options)
	{
		return \cloudflow\api_helper::call('proofscope.add_note', array('view' => $view, 'root_view' => $root_view, 'note' => $note, 'options' => $options));
	}
}

namespace cloudflow\proofscope
{
	function delete_note($view, $note, $options)
	{
		return \cloudflow\api_helper::call('proofscope.delete_note', array('view' => $view, 'note' => $note, 'options' => $options));
	}
}

namespace cloudflow\proofscope
{
	function get_notes($views, $options)
	{
		return \cloudflow\api_helper::call('proofscope.get_notes', array('views' => $views, 'options' => $options));
	}
}

namespace cloudflow\proofscope
{
	function save_note($view, $note, $options)
	{
		return \cloudflow\api_helper::call('proofscope.save_note', array('view' => $view, 'note' => $note, 'options' => $options));
	}
}

namespace cloudflow\proofscope
{
	function login_with_guest_token($token, $params)
	{
		return \cloudflow\api_helper::call('proofscope.login_with_guest_token', array('token' => $token, 'params' => $params));
	}
}

namespace cloudflow\proofscope
{
	function create_view_url($host_url, $file_url, $permissions)
	{
		return \cloudflow\api_helper::call('proofscope.create_view_url', array('host_url' => $host_url, 'file_url' => $file_url, 'permissions' => $permissions));
	}
}

namespace cloudflow\proofscope
{
	function create_diff_url($host_url, $file_url, $fileB_url, $permissions)
	{
		return \cloudflow\api_helper::call('proofscope.create_diff_url', array('host_url' => $host_url, 'file_url' => $file_url, 'fileB_url' => $fileB_url, 'permissions' => $permissions));
	}
}

namespace cloudflow\proofscope
{
	function create_view_folder_url($host_url, $folder_url, $email, $permissions)
	{
		return \cloudflow\api_helper::call('proofscope.create_view_folder_url', array('host_url' => $host_url, 'folder_url' => $folder_url, 'email' => $email, 'permissions' => $permissions));
	}
}

namespace cloudflow\proofscope
{
	function create_url($host, $asset_url, $permissions, $expiry, $username, $diff_url)
	{
		return \cloudflow\api_helper::call('proofscope.create_url', array('host' => $host, 'asset_url' => $asset_url, 'permissions' => $permissions, 'expiry' => $expiry, 'username' => $username, 'diff_url' => $diff_url));
	}
}

namespace cloudflow\proofscope
{
	function create_url_with_parameters($host_url, $username, $expiry, $parameters)
	{
		return \cloudflow\api_helper::call('proofscope.create_url_with_parameters', array('host_url' => $host_url, 'username' => $username, 'expiry' => $expiry, 'parameters' => $parameters));
	}
}

namespace cloudflow\proofscope
{
	function invite($asset_url, $email_addresses, $email_message, $host, $permissions, $expiry)
	{
		return \cloudflow\api_helper::call('proofscope.invite', array('asset_url' => $asset_url, 'email_addresses' => $email_addresses, 'email_message' => $email_message, 'host' => $host, 'permissions' => $permissions, 'expiry' => $expiry));
	}
}

namespace cloudflow\notes
{
}

namespace cloudflow\notes
{
	function count($query, $options)
	{
		return \cloudflow\api_helper::call('notes.count', array('query' => $query, 'options' => $options));
	}
}

namespace cloudflow\notes
{
	function create($data)
	{
		return \cloudflow\api_helper::call('notes.create', array('data' => $data));
	}
}

namespace cloudflow\notes
{
	function delete($id)
	{
		return \cloudflow\api_helper::call('notes.delete', array('id' => $id));
	}
}

namespace cloudflow\notes
{
	function delete_multiple($ids)
	{
		return \cloudflow\api_helper::call('notes.delete_multiple', array('ids' => $ids));
	}
}

namespace cloudflow\notes
{
	function delete_by_query($query, $options)
	{
		return \cloudflow\api_helper::call('notes.delete_by_query', array('query' => $query, 'options' => $options));
	}
}

namespace cloudflow\notes
{
	function get($id)
	{
		return \cloudflow\api_helper::call('notes.get', array('id' => $id));
	}
}

namespace cloudflow\notes
{
	function list_all($query, $fields)
	{
		return \cloudflow\api_helper::call('notes.list', array('query' => $query, 'fields' => $fields));
	}
}

namespace cloudflow\notes
{
	function list_with_options($query, $order_by, $fields, $options)
	{
		return \cloudflow\api_helper::call('notes.list_with_options', array('query' => $query, 'order_by' => $order_by, 'fields' => $fields, 'options' => $options));
	}
}

namespace cloudflow\notes
{
	function remove_keys($id, $keys)
	{
		return \cloudflow\api_helper::call('notes.remove_keys', array('id' => $id, 'keys' => $keys));
	}
}

namespace cloudflow\notes
{
	function remove_keys_by_query($query, $keys, $options)
	{
		return \cloudflow\api_helper::call('notes.remove_keys_by_query', array('query' => $query, 'keys' => $keys, 'options' => $options));
	}
}

namespace cloudflow\notes
{
	function set_keys($id, $key_data)
	{
		return \cloudflow\api_helper::call('notes.set_keys', array('id' => $id, 'key_data' => $key_data));
	}
}

namespace cloudflow\notes
{
	function set_keys_by_query($query, $key_data, $options)
	{
		return \cloudflow\api_helper::call('notes.set_keys_by_query', array('query' => $query, 'key_data' => $key_data, 'options' => $options));
	}
}

namespace cloudflow\notes
{
	function update($data)
	{
		return \cloudflow\api_helper::call('notes.update', array('data' => $data));
	}
}

namespace cloudflow\notes
{
	function add_comment($notes_id, $note_id, $comment, $options)
	{
		return \cloudflow\api_helper::call('notes.add_comment', array('notes_id' => $notes_id, 'note_id' => $note_id, 'comment' => $comment, 'options' => $options));
	}
}

namespace cloudflow\notes
{
	function add_note($notes_id, $note, $options)
	{
		return \cloudflow\api_helper::call('notes.add_note', array('notes_id' => $notes_id, 'note' => $note, 'options' => $options));
	}
}

namespace cloudflow\notes
{
	function delete_note($notes_id, $note, $options)
	{
		return \cloudflow\api_helper::call('notes.delete_note', array('notes_id' => $notes_id, 'note' => $note, 'options' => $options));
	}
}

namespace cloudflow\notes
{
	function save_note($notes_id, $note, $options)
	{
		return \cloudflow\api_helper::call('notes.save_note', array('notes_id' => $notes_id, 'note' => $note, 'options' => $options));
	}
}

namespace cloudflow\notes
{
	function get_by_asset_id_with_options($asset_id, $options)
	{
		return \cloudflow\api_helper::call('notes.get_by_asset_id_with_options', array('asset_id' => $asset_id, 'options' => $options));
	}
}

namespace cloudflow\notes
{
	function get_by_asset_id($asset_id, $comment_format)
	{
		return \cloudflow\api_helper::call('notes.get_by_asset_id', array('asset_id' => $asset_id, 'comment_format' => $comment_format));
	}
}

namespace cloudflow\notes
{
	function get_by_notes_id($notes_id, $options)
	{
		return \cloudflow\api_helper::call('notes.get_by_notes_id', array('notes_id' => $notes_id, 'options' => $options));
	}
}

namespace cloudflow\notes
{
	function get_overview_by_reference_with_options($reference, $options)
	{
		return \cloudflow\api_helper::call('notes.get_overview_by_reference_with_options', array('reference' => $reference, 'options' => $options));
	}
}

namespace cloudflow\notes
{
	function get_overview_by_reference($reference, $only_comments, $comment_format)
	{
		return \cloudflow\api_helper::call('notes.get_overview_by_reference', array('reference' => $reference, 'only_comments' => $only_comments, 'comment_format' => $comment_format));
	}
}

namespace cloudflow\notes
{
	function get_overview_by_proofscope_view($view, $options)
	{
		return \cloudflow\api_helper::call('notes.get_overview_by_proofscope_view', array('view' => $view, 'options' => $options));
	}
}

namespace cloudflow\ic3d
{
}

namespace cloudflow\ic3d
{
	function get_label_info($url)
	{
		return \cloudflow\api_helper::call('ic3d.get_label_info', array('url' => $url));
	}
}

namespace cloudflow\ic3d
{
	function render_labels($url, $options)
	{
		return \cloudflow\api_helper::call('ic3d.render_labels', array('url' => $url, 'options' => $options));
	}
}

namespace cloudflow\ic3d
{
	function render_view_to_file_with_options($url, $view_url, $options)
	{
		return \cloudflow\api_helper::call('ic3d.render_view_to_file_with_options', array('url' => $url, 'view_url' => $view_url, 'options' => $options));
	}
}

namespace cloudflow\ic3d
{
	function render_view_to_file($url, $view, $view_url, $document_type, $size, $overwrite)
	{
		return \cloudflow\api_helper::call('ic3d.render_view_to_file', array('url' => $url, 'view' => $view, 'view_url' => $view_url, 'document_type' => $document_type, 'size' => $size, 'overwrite' => $overwrite));
	}
}

namespace cloudflow\ic3d
{
	function replace_labels($url, $replacements, $options)
	{
		return \cloudflow\api_helper::call('ic3d.replace_labels', array('url' => $url, 'replacements' => $replacements, 'options' => $options));
	}
}

namespace cloudflow\software_update
{
}

namespace cloudflow\software_update
{
	function create($data)
	{
		return \cloudflow\api_helper::call('software_update.create', array('data' => $data));
	}
}

namespace cloudflow\software_update
{
	function delete($id)
	{
		return \cloudflow\api_helper::call('software_update.delete', array('id' => $id));
	}
}

namespace cloudflow\software_update
{
	function delete_multiple($ids)
	{
		return \cloudflow\api_helper::call('software_update.delete_multiple', array('ids' => $ids));
	}
}

namespace cloudflow\software_update
{
	function delete_by_query($query, $options)
	{
		return \cloudflow\api_helper::call('software_update.delete_by_query', array('query' => $query, 'options' => $options));
	}
}

namespace cloudflow\software_update
{
	function get($id)
	{
		return \cloudflow\api_helper::call('software_update.get', array('id' => $id));
	}
}

namespace cloudflow\software_update
{
	function list_all($query, $fields)
	{
		return \cloudflow\api_helper::call('software_update.list', array('query' => $query, 'fields' => $fields));
	}
}

namespace cloudflow\software_update
{
	function list_with_options($query, $order_by, $fields, $options)
	{
		return \cloudflow\api_helper::call('software_update.list_with_options', array('query' => $query, 'order_by' => $order_by, 'fields' => $fields, 'options' => $options));
	}
}

namespace cloudflow\software_update
{
	function check_for_updates($do_download)
	{
		return \cloudflow\api_helper::call('software_update.check_for_updates', array('do_download' => $do_download));
	}
}

namespace cloudflow\software_update
{
	function download_archive($update_id)
	{
		return \cloudflow\api_helper::call('software_update.download_archive', array('update_id' => $update_id));
	}
}

namespace cloudflow\software_update
{
	function list_updates()
	{
		return \cloudflow\api_helper::call('software_update.list_updates', array());
	}
}

namespace cloudflow\calendar
{
}

namespace cloudflow\calendar
{
	function count($query, $options)
	{
		return \cloudflow\api_helper::call('calendar.count', array('query' => $query, 'options' => $options));
	}
}

namespace cloudflow\calendar
{
	function create($data)
	{
		return \cloudflow\api_helper::call('calendar.create', array('data' => $data));
	}
}

namespace cloudflow\calendar
{
	function delete($id)
	{
		return \cloudflow\api_helper::call('calendar.delete', array('id' => $id));
	}
}

namespace cloudflow\calendar
{
	function delete_multiple($ids)
	{
		return \cloudflow\api_helper::call('calendar.delete_multiple', array('ids' => $ids));
	}
}

namespace cloudflow\calendar
{
	function delete_by_query($query, $options)
	{
		return \cloudflow\api_helper::call('calendar.delete_by_query', array('query' => $query, 'options' => $options));
	}
}

namespace cloudflow\calendar
{
	function get($id)
	{
		return \cloudflow\api_helper::call('calendar.get', array('id' => $id));
	}
}

namespace cloudflow\calendar
{
	function list_all($query, $fields)
	{
		return \cloudflow\api_helper::call('calendar.list', array('query' => $query, 'fields' => $fields));
	}
}

namespace cloudflow\calendar
{
	function list_with_options($query, $order_by, $fields, $options)
	{
		return \cloudflow\api_helper::call('calendar.list_with_options', array('query' => $query, 'order_by' => $order_by, 'fields' => $fields, 'options' => $options));
	}
}

namespace cloudflow\calendar
{
	function remove_keys($id, $keys)
	{
		return \cloudflow\api_helper::call('calendar.remove_keys', array('id' => $id, 'keys' => $keys));
	}
}

namespace cloudflow\calendar
{
	function remove_keys_by_query($query, $keys, $options)
	{
		return \cloudflow\api_helper::call('calendar.remove_keys_by_query', array('query' => $query, 'keys' => $keys, 'options' => $options));
	}
}

namespace cloudflow\calendar
{
	function set_keys($id, $key_data)
	{
		return \cloudflow\api_helper::call('calendar.set_keys', array('id' => $id, 'key_data' => $key_data));
	}
}

namespace cloudflow\calendar
{
	function set_keys_by_query($query, $key_data, $options)
	{
		return \cloudflow\api_helper::call('calendar.set_keys_by_query', array('query' => $query, 'key_data' => $key_data, 'options' => $options));
	}
}

namespace cloudflow\calendar
{
	function update($data)
	{
		return \cloudflow\api_helper::call('calendar.update', array('data' => $data));
	}
}

namespace cloudflow\calendar
{
	function add_item($calendar_id, $data, $options)
	{
		return \cloudflow\api_helper::call('calendar.add_item', array('calendar_id' => $calendar_id, 'data' => $data, 'options' => $options));
	}
}

namespace cloudflow\calendar
{
	function calculate_offsetted_time($calendar_id, $time, $offset, $options)
	{
		return \cloudflow\api_helper::call('calendar.calculate_offsetted_time', array('calendar_id' => $calendar_id, 'time' => $time, 'offset' => $offset, 'options' => $options));
	}
}

namespace cloudflow\calendar
{
	function get_item($calendar_id, $item_id)
	{
		return \cloudflow\api_helper::call('calendar.get_item', array('calendar_id' => $calendar_id, 'item_id' => $item_id));
	}
}

namespace cloudflow\calendar
{
	function get_visualization_data($query, $from_date, $to_date, $options)
	{
		return \cloudflow\api_helper::call('calendar.get_visualization_data', array('query' => $query, 'from_date' => $from_date, 'to_date' => $to_date, 'options' => $options));
	}
}

namespace cloudflow\calendar
{
	function remove_item($calendar_id, $item_id)
	{
		return \cloudflow\api_helper::call('calendar.remove_item', array('calendar_id' => $calendar_id, 'item_id' => $item_id));
	}
}

namespace cloudflow\calendar
{
	function update_item($calendar_id, $data, $options)
	{
		return \cloudflow\api_helper::call('calendar.update_item', array('calendar_id' => $calendar_id, 'data' => $data, 'options' => $options));
	}
}

namespace cloudflow\task_list
{
}

namespace cloudflow\task_list
{
	function count($query, $options)
	{
		return \cloudflow\api_helper::call('task_list.count', array('query' => $query, 'options' => $options));
	}
}

namespace cloudflow\task_list
{
	function create($data)
	{
		return \cloudflow\api_helper::call('task_list.create', array('data' => $data));
	}
}

namespace cloudflow\task_list
{
	function delete($id)
	{
		return \cloudflow\api_helper::call('task_list.delete', array('id' => $id));
	}
}

namespace cloudflow\task_list
{
	function delete_multiple($ids)
	{
		return \cloudflow\api_helper::call('task_list.delete_multiple', array('ids' => $ids));
	}
}

namespace cloudflow\task_list
{
	function delete_by_query($query, $options)
	{
		return \cloudflow\api_helper::call('task_list.delete_by_query', array('query' => $query, 'options' => $options));
	}
}

namespace cloudflow\task_list
{
	function get($id)
	{
		return \cloudflow\api_helper::call('task_list.get', array('id' => $id));
	}
}

namespace cloudflow\task_list
{
	function list_all($query, $fields)
	{
		return \cloudflow\api_helper::call('task_list.list', array('query' => $query, 'fields' => $fields));
	}
}

namespace cloudflow\task_list
{
	function list_with_options($query, $order_by, $fields, $options)
	{
		return \cloudflow\api_helper::call('task_list.list_with_options', array('query' => $query, 'order_by' => $order_by, 'fields' => $fields, 'options' => $options));
	}
}

namespace cloudflow\task_list
{
	function remove_keys($id, $keys)
	{
		return \cloudflow\api_helper::call('task_list.remove_keys', array('id' => $id, 'keys' => $keys));
	}
}

namespace cloudflow\task_list
{
	function remove_keys_by_query($query, $keys, $options)
	{
		return \cloudflow\api_helper::call('task_list.remove_keys_by_query', array('query' => $query, 'keys' => $keys, 'options' => $options));
	}
}

namespace cloudflow\task_list
{
	function set_keys($id, $key_data)
	{
		return \cloudflow\api_helper::call('task_list.set_keys', array('id' => $id, 'key_data' => $key_data));
	}
}

namespace cloudflow\task_list
{
	function set_keys_by_query($query, $key_data, $options)
	{
		return \cloudflow\api_helper::call('task_list.set_keys_by_query', array('query' => $query, 'key_data' => $key_data, 'options' => $options));
	}
}

namespace cloudflow\task_list
{
	function update($data)
	{
		return \cloudflow\api_helper::call('task_list.update', array('data' => $data));
	}
}

namespace cloudflow\task_list
{
	function add_task($task_list_id, $data, $options)
	{
		return \cloudflow\api_helper::call('task_list.add_task', array('task_list_id' => $task_list_id, 'data' => $data, 'options' => $options));
	}
}

namespace cloudflow\task_list
{
	function get_form($task_list_id, $task_id, $form_type)
	{
		return \cloudflow\api_helper::call('task_list.get_form', array('task_list_id' => $task_list_id, 'task_id' => $task_id, 'form_type' => $form_type));
	}
}

namespace cloudflow\task_list
{
	function get_task($task_list_id, $task_id)
	{
		return \cloudflow\api_helper::call('task_list.get_task', array('task_list_id' => $task_list_id, 'task_id' => $task_id));
	}
}

namespace cloudflow\task_list
{
	function get_visualization_data($query, $from_date, $to_date, $options)
	{
		return \cloudflow\api_helper::call('task_list.get_visualization_data', array('query' => $query, 'from_date' => $from_date, 'to_date' => $to_date, 'options' => $options));
	}
}

namespace cloudflow\task_list
{
	function mark($task_list_id, $item_id, $action, $options)
	{
		return \cloudflow\api_helper::call('task_list.mark', array('task_list_id' => $task_list_id, 'item_id' => $item_id, 'action' => $action, 'options' => $options));
	}
}

namespace cloudflow\task_list
{
	function remove_task($task_list_id, $task_id, $options)
	{
		return \cloudflow\api_helper::call('task_list.remove_task', array('task_list_id' => $task_list_id, 'task_id' => $task_id, 'options' => $options));
	}
}

namespace cloudflow\task_list
{
	function update_task($task_list_id, $data, $options)
	{
		return \cloudflow\api_helper::call('task_list.update_task', array('task_list_id' => $task_list_id, 'data' => $data, 'options' => $options));
	}
}

namespace cloudflow\job
{
}

namespace cloudflow\job
{
	function count($query, $options)
	{
		return \cloudflow\api_helper::call('job.count', array('query' => $query, 'options' => $options));
	}
}

namespace cloudflow\job
{
	function create($data)
	{
		return \cloudflow\api_helper::call('job.create', array('data' => $data));
	}
}

namespace cloudflow\job
{
	function delete($id)
	{
		return \cloudflow\api_helper::call('job.delete', array('id' => $id));
	}
}

namespace cloudflow\job
{
	function delete_multiple($ids)
	{
		return \cloudflow\api_helper::call('job.delete_multiple', array('ids' => $ids));
	}
}

namespace cloudflow\job
{
	function delete_by_query($query, $options)
	{
		return \cloudflow\api_helper::call('job.delete_by_query', array('query' => $query, 'options' => $options));
	}
}

namespace cloudflow\job
{
	function get($id)
	{
		return \cloudflow\api_helper::call('job.get', array('id' => $id));
	}
}

namespace cloudflow\job
{
	function get_copy_of($id)
	{
		return \cloudflow\api_helper::call('job.get_copy_of', array('id' => $id));
	}
}

namespace cloudflow\job
{
	function list_all($query, $fields)
	{
		return \cloudflow\api_helper::call('job.list', array('query' => $query, 'fields' => $fields));
	}
}

namespace cloudflow\job
{
	function list_with_options($query, $order_by, $fields, $options)
	{
		return \cloudflow\api_helper::call('job.list_with_options', array('query' => $query, 'order_by' => $order_by, 'fields' => $fields, 'options' => $options));
	}
}

namespace cloudflow\job
{
	function remove_keys($id, $keys)
	{
		return \cloudflow\api_helper::call('job.remove_keys', array('id' => $id, 'keys' => $keys));
	}
}

namespace cloudflow\job
{
	function remove_keys_by_query($query, $keys, $options)
	{
		return \cloudflow\api_helper::call('job.remove_keys_by_query', array('query' => $query, 'keys' => $keys, 'options' => $options));
	}
}

namespace cloudflow\job
{
	function set_keys($id, $key_data)
	{
		return \cloudflow\api_helper::call('job.set_keys', array('id' => $id, 'key_data' => $key_data));
	}
}

namespace cloudflow\job
{
	function set_keys_by_query($query, $key_data, $options)
	{
		return \cloudflow\api_helper::call('job.set_keys_by_query', array('query' => $query, 'key_data' => $key_data, 'options' => $options));
	}
}

namespace cloudflow\job
{
	function add_task($project_id, $data, $options)
	{
		return \cloudflow\api_helper::call('job.add_task', array('project_id' => $project_id, 'data' => $data, 'options' => $options));
	}
}

namespace cloudflow\job
{
	function calculate($data_or_id, $what, $parameters)
	{
		return \cloudflow\api_helper::call('job.calculate', array('data_or_id' => $data_or_id, 'what' => $what, 'parameters' => $parameters));
	}
}

namespace cloudflow\job
{
	function get_form($project_id, $form_type)
	{
		return \cloudflow\api_helper::call('job.get_form', array('project_id' => $project_id, 'form_type' => $form_type));
	}
}

namespace cloudflow\job
{
	function get_task($project_id, $task_id)
	{
		return \cloudflow\api_helper::call('job.get_task', array('project_id' => $project_id, 'task_id' => $task_id));
	}
}

namespace cloudflow\job
{
	function get_task_list_visualization_data($id, $options)
	{
		return \cloudflow\api_helper::call('job.get_task_list_visualization_data', array('id' => $id, 'options' => $options));
	}
}

namespace cloudflow\job
{
	function get_recursive($id, $options)
	{
		return \cloudflow\api_helper::call('job.get_recursive', array('id' => $id, 'options' => $options));
	}
}

namespace cloudflow\job
{
	function get_by_project_id($project_id, $options)
	{
		return \cloudflow\api_helper::call('job.get_by_project_id', array('project_id' => $project_id, 'options' => $options));
	}
}

namespace cloudflow\job
{
	function mark_task($project_id, $task_id, $action, $options)
	{
		return \cloudflow\api_helper::call('job.mark_task', array('project_id' => $project_id, 'task_id' => $task_id, 'action' => $action, 'options' => $options));
	}
}

namespace cloudflow\job
{
	function prepare_schedule($query, $options)
	{
		return \cloudflow\api_helper::call('job.prepare_schedule', array('query' => $query, 'options' => $options));
	}
}

namespace cloudflow\job
{
	function remove_task($project_id, $task_id, $options)
	{
		return \cloudflow\api_helper::call('job.remove_task', array('project_id' => $project_id, 'task_id' => $task_id, 'options' => $options));
	}
}

namespace cloudflow\job
{
	function schedule($query, $algorithm, $parameters, $options)
	{
		return \cloudflow\api_helper::call('job.schedule', array('query' => $query, 'algorithm' => $algorithm, 'parameters' => $parameters, 'options' => $options));
	}
}

namespace cloudflow\job
{
	function set_state($project_id, $state)
	{
		return \cloudflow\api_helper::call('job.set_state', array('project_id' => $project_id, 'state' => $state));
	}
}

namespace cloudflow\job
{
	function update($data)
	{
		return \cloudflow\api_helper::call('job.update', array('data' => $data));
	}
}

namespace cloudflow\job
{
	function update_task($project_id, $data, $options)
	{
		return \cloudflow\api_helper::call('job.update_task', array('project_id' => $project_id, 'data' => $data, 'options' => $options));
	}
}

namespace cloudflow\job\resource
{
	function count($query, $options)
	{
		return \cloudflow\api_helper::call('job.resource.count', array('query' => $query, 'options' => $options));
	}
}

namespace cloudflow\job\resource
{
	function create($data)
	{
		return \cloudflow\api_helper::call('job.resource.create', array('data' => $data));
	}
}

namespace cloudflow\job\resource
{
	function delete($id)
	{
		return \cloudflow\api_helper::call('job.resource.delete', array('id' => $id));
	}
}

namespace cloudflow\job\resource
{
	function delete_multiple($ids)
	{
		return \cloudflow\api_helper::call('job.resource.delete_multiple', array('ids' => $ids));
	}
}

namespace cloudflow\job\resource
{
	function delete_by_query($query, $options)
	{
		return \cloudflow\api_helper::call('job.resource.delete_by_query', array('query' => $query, 'options' => $options));
	}
}

namespace cloudflow\job\resource
{
	function get($id)
	{
		return \cloudflow\api_helper::call('job.resource.get', array('id' => $id));
	}
}

namespace cloudflow\job\resource
{
	function list_all($query, $fields)
	{
		return \cloudflow\api_helper::call('job.resource.list', array('query' => $query, 'fields' => $fields));
	}
}

namespace cloudflow\job\resource
{
	function list_with_options($query, $order_by, $fields, $options)
	{
		return \cloudflow\api_helper::call('job.resource.list_with_options', array('query' => $query, 'order_by' => $order_by, 'fields' => $fields, 'options' => $options));
	}
}

namespace cloudflow\job\resource
{
	function remove_keys($id, $keys)
	{
		return \cloudflow\api_helper::call('job.resource.remove_keys', array('id' => $id, 'keys' => $keys));
	}
}

namespace cloudflow\job\resource
{
	function remove_keys_by_query($query, $keys, $options)
	{
		return \cloudflow\api_helper::call('job.resource.remove_keys_by_query', array('query' => $query, 'keys' => $keys, 'options' => $options));
	}
}

namespace cloudflow\job\resource
{
	function set_keys($id, $key_data)
	{
		return \cloudflow\api_helper::call('job.resource.set_keys', array('id' => $id, 'key_data' => $key_data));
	}
}

namespace cloudflow\job\resource
{
	function set_keys_by_query($query, $key_data, $options)
	{
		return \cloudflow\api_helper::call('job.resource.set_keys_by_query', array('query' => $query, 'key_data' => $key_data, 'options' => $options));
	}
}

namespace cloudflow\job\resource
{
	function update($data)
	{
		return \cloudflow\api_helper::call('job.resource.update', array('data' => $data));
	}
}

namespace cloudflow\project
{
}

namespace cloudflow\project
{
	function count($query, $options)
	{
		return \cloudflow\api_helper::call('project.count', array('query' => $query, 'options' => $options));
	}
}

namespace cloudflow\project
{
	function create($data)
	{
		return \cloudflow\api_helper::call('project.create', array('data' => $data));
	}
}

namespace cloudflow\project
{
	function delete($id)
	{
		return \cloudflow\api_helper::call('project.delete', array('id' => $id));
	}
}

namespace cloudflow\project
{
	function delete_multiple($ids)
	{
		return \cloudflow\api_helper::call('project.delete_multiple', array('ids' => $ids));
	}
}

namespace cloudflow\project
{
	function delete_by_query($query, $options)
	{
		return \cloudflow\api_helper::call('project.delete_by_query', array('query' => $query, 'options' => $options));
	}
}

namespace cloudflow\project
{
	function get($id)
	{
		return \cloudflow\api_helper::call('project.get', array('id' => $id));
	}
}

namespace cloudflow\project
{
	function get_copy_of($id)
	{
		return \cloudflow\api_helper::call('project.get_copy_of', array('id' => $id));
	}
}

namespace cloudflow\project
{
	function list_all($query, $fields)
	{
		return \cloudflow\api_helper::call('project.list', array('query' => $query, 'fields' => $fields));
	}
}

namespace cloudflow\project
{
	function list_with_options($query, $order_by, $fields, $options)
	{
		return \cloudflow\api_helper::call('project.list_with_options', array('query' => $query, 'order_by' => $order_by, 'fields' => $fields, 'options' => $options));
	}
}

namespace cloudflow\project
{
	function remove_keys($id, $keys)
	{
		return \cloudflow\api_helper::call('project.remove_keys', array('id' => $id, 'keys' => $keys));
	}
}

namespace cloudflow\project
{
	function remove_keys_by_query($query, $keys, $options)
	{
		return \cloudflow\api_helper::call('project.remove_keys_by_query', array('query' => $query, 'keys' => $keys, 'options' => $options));
	}
}

namespace cloudflow\project
{
	function set_keys($id, $key_data)
	{
		return \cloudflow\api_helper::call('project.set_keys', array('id' => $id, 'key_data' => $key_data));
	}
}

namespace cloudflow\project
{
	function set_keys_by_query($query, $key_data, $options)
	{
		return \cloudflow\api_helper::call('project.set_keys_by_query', array('query' => $query, 'key_data' => $key_data, 'options' => $options));
	}
}

namespace cloudflow\project
{
	function add_task($project_id, $data, $options)
	{
		return \cloudflow\api_helper::call('project.add_task', array('project_id' => $project_id, 'data' => $data, 'options' => $options));
	}
}

namespace cloudflow\project
{
	function calculate($data_or_id, $what, $parameters)
	{
		return \cloudflow\api_helper::call('project.calculate', array('data_or_id' => $data_or_id, 'what' => $what, 'parameters' => $parameters));
	}
}

namespace cloudflow\project
{
	function get_form($project_id, $form_type)
	{
		return \cloudflow\api_helper::call('project.get_form', array('project_id' => $project_id, 'form_type' => $form_type));
	}
}

namespace cloudflow\project
{
	function get_task($project_id, $task_id)
	{
		return \cloudflow\api_helper::call('project.get_task', array('project_id' => $project_id, 'task_id' => $task_id));
	}
}

namespace cloudflow\project
{
	function get_task_list_visualization_data($id, $options)
	{
		return \cloudflow\api_helper::call('project.get_task_list_visualization_data', array('id' => $id, 'options' => $options));
	}
}

namespace cloudflow\project
{
	function get_recursive($id, $options)
	{
		return \cloudflow\api_helper::call('project.get_recursive', array('id' => $id, 'options' => $options));
	}
}

namespace cloudflow\project
{
	function get_by_project_id($project_id, $options)
	{
		return \cloudflow\api_helper::call('project.get_by_project_id', array('project_id' => $project_id, 'options' => $options));
	}
}

namespace cloudflow\project
{
	function mark_task($project_id, $task_id, $action, $options)
	{
		return \cloudflow\api_helper::call('project.mark_task', array('project_id' => $project_id, 'task_id' => $task_id, 'action' => $action, 'options' => $options));
	}
}

namespace cloudflow\project
{
	function prepare_schedule($query, $options)
	{
		return \cloudflow\api_helper::call('project.prepare_schedule', array('query' => $query, 'options' => $options));
	}
}

namespace cloudflow\project
{
	function remove_task($project_id, $task_id, $options)
	{
		return \cloudflow\api_helper::call('project.remove_task', array('project_id' => $project_id, 'task_id' => $task_id, 'options' => $options));
	}
}

namespace cloudflow\project
{
	function schedule($query, $algorithm, $parameters, $options)
	{
		return \cloudflow\api_helper::call('project.schedule', array('query' => $query, 'algorithm' => $algorithm, 'parameters' => $parameters, 'options' => $options));
	}
}

namespace cloudflow\project
{
	function set_state($project_id, $state)
	{
		return \cloudflow\api_helper::call('project.set_state', array('project_id' => $project_id, 'state' => $state));
	}
}

namespace cloudflow\project
{
	function update($data)
	{
		return \cloudflow\api_helper::call('project.update', array('data' => $data));
	}
}

namespace cloudflow\project
{
	function update_task($project_id, $data, $options)
	{
		return \cloudflow\api_helper::call('project.update_task', array('project_id' => $project_id, 'data' => $data, 'options' => $options));
	}
}

namespace cloudflow\project\resource
{
	function count($query, $options)
	{
		return \cloudflow\api_helper::call('project.resource.count', array('query' => $query, 'options' => $options));
	}
}

namespace cloudflow\project\resource
{
	function create($data)
	{
		return \cloudflow\api_helper::call('project.resource.create', array('data' => $data));
	}
}

namespace cloudflow\project\resource
{
	function delete($id)
	{
		return \cloudflow\api_helper::call('project.resource.delete', array('id' => $id));
	}
}

namespace cloudflow\project\resource
{
	function delete_multiple($ids)
	{
		return \cloudflow\api_helper::call('project.resource.delete_multiple', array('ids' => $ids));
	}
}

namespace cloudflow\project\resource
{
	function delete_by_query($query, $options)
	{
		return \cloudflow\api_helper::call('project.resource.delete_by_query', array('query' => $query, 'options' => $options));
	}
}

namespace cloudflow\project\resource
{
	function get($id)
	{
		return \cloudflow\api_helper::call('project.resource.get', array('id' => $id));
	}
}

namespace cloudflow\project\resource
{
	function list_all($query, $fields)
	{
		return \cloudflow\api_helper::call('project.resource.list', array('query' => $query, 'fields' => $fields));
	}
}

namespace cloudflow\project\resource
{
	function list_with_options($query, $order_by, $fields, $options)
	{
		return \cloudflow\api_helper::call('project.resource.list_with_options', array('query' => $query, 'order_by' => $order_by, 'fields' => $fields, 'options' => $options));
	}
}

namespace cloudflow\project\resource
{
	function remove_keys($id, $keys)
	{
		return \cloudflow\api_helper::call('project.resource.remove_keys', array('id' => $id, 'keys' => $keys));
	}
}

namespace cloudflow\project\resource
{
	function remove_keys_by_query($query, $keys, $options)
	{
		return \cloudflow\api_helper::call('project.resource.remove_keys_by_query', array('query' => $query, 'keys' => $keys, 'options' => $options));
	}
}

namespace cloudflow\project\resource
{
	function set_keys($id, $key_data)
	{
		return \cloudflow\api_helper::call('project.resource.set_keys', array('id' => $id, 'key_data' => $key_data));
	}
}

namespace cloudflow\project\resource
{
	function set_keys_by_query($query, $key_data, $options)
	{
		return \cloudflow\api_helper::call('project.resource.set_keys_by_query', array('query' => $query, 'key_data' => $key_data, 'options' => $options));
	}
}

namespace cloudflow\project\resource
{
	function update($data)
	{
		return \cloudflow\api_helper::call('project.resource.update', array('data' => $data));
	}
}

namespace cloudflow\form
{
}

namespace cloudflow\form
{
	function count($query, $options)
	{
		return \cloudflow\api_helper::call('form.count', array('query' => $query, 'options' => $options));
	}
}

namespace cloudflow\form
{
	function create($data)
	{
		return \cloudflow\api_helper::call('form.create', array('data' => $data));
	}
}

namespace cloudflow\form
{
	function delete($id)
	{
		return \cloudflow\api_helper::call('form.delete', array('id' => $id));
	}
}

namespace cloudflow\form
{
	function delete_multiple($ids)
	{
		return \cloudflow\api_helper::call('form.delete_multiple', array('ids' => $ids));
	}
}

namespace cloudflow\form
{
	function delete_by_query($query, $options)
	{
		return \cloudflow\api_helper::call('form.delete_by_query', array('query' => $query, 'options' => $options));
	}
}

namespace cloudflow\form
{
	function get($id)
	{
		return \cloudflow\api_helper::call('form.get', array('id' => $id));
	}
}

namespace cloudflow\form
{
	function list_all($query, $fields)
	{
		return \cloudflow\api_helper::call('form.list', array('query' => $query, 'fields' => $fields));
	}
}

namespace cloudflow\form
{
	function list_with_options($query, $order_by, $fields, $options)
	{
		return \cloudflow\api_helper::call('form.list_with_options', array('query' => $query, 'order_by' => $order_by, 'fields' => $fields, 'options' => $options));
	}
}

namespace cloudflow\form
{
	function remove_keys($id, $keys)
	{
		return \cloudflow\api_helper::call('form.remove_keys', array('id' => $id, 'keys' => $keys));
	}
}

namespace cloudflow\form
{
	function remove_keys_by_query($query, $keys, $options)
	{
		return \cloudflow\api_helper::call('form.remove_keys_by_query', array('query' => $query, 'keys' => $keys, 'options' => $options));
	}
}

namespace cloudflow\form
{
	function set_keys($id, $key_data)
	{
		return \cloudflow\api_helper::call('form.set_keys', array('id' => $id, 'key_data' => $key_data));
	}
}

namespace cloudflow\form
{
	function set_keys_by_query($query, $key_data, $options)
	{
		return \cloudflow\api_helper::call('form.set_keys_by_query', array('query' => $query, 'key_data' => $key_data, 'options' => $options));
	}
}

namespace cloudflow\form
{
	function update($data)
	{
		return \cloudflow\api_helper::call('form.update', array('data' => $data));
	}
}

namespace cloudflow\form
{
	function upload($contents)
	{
		return \cloudflow\api_helper::call('form.upload', array('contents' => $contents));
	}
}

namespace cloudflow\form
{
	function get_form($whitepaper_name, $form_name)
	{
		return \cloudflow\api_helper::call('form.get_form', array('whitepaper_name' => $whitepaper_name, 'form_name' => $form_name));
	}
}

namespace cloudflow\bluecollardefinition
{
}

namespace cloudflow\bluecollardefinition
{
	function count($query, $options)
	{
		return \cloudflow\api_helper::call('bluecollardefinition.count', array('query' => $query, 'options' => $options));
	}
}

namespace cloudflow\bluecollardefinition
{
	function create($data)
	{
		return \cloudflow\api_helper::call('bluecollardefinition.create', array('data' => $data));
	}
}

namespace cloudflow\bluecollardefinition
{
	function download($id)
	{
		return \cloudflow\api_helper::call('bluecollardefinition.download', array('id' => $id));
	}
}

namespace cloudflow\bluecollardefinition
{
	function delete($id)
	{
		return \cloudflow\api_helper::call('bluecollardefinition.delete', array('id' => $id));
	}
}

namespace cloudflow\bluecollardefinition
{
	function delete_multiple($ids)
	{
		return \cloudflow\api_helper::call('bluecollardefinition.delete_multiple', array('ids' => $ids));
	}
}

namespace cloudflow\bluecollardefinition
{
	function delete_by_query($query, $options)
	{
		return \cloudflow\api_helper::call('bluecollardefinition.delete_by_query', array('query' => $query, 'options' => $options));
	}
}

namespace cloudflow\bluecollardefinition
{
	function get($id)
	{
		return \cloudflow\api_helper::call('bluecollardefinition.get', array('id' => $id));
	}
}

namespace cloudflow\bluecollardefinition
{
	function list_all($query, $fields)
	{
		return \cloudflow\api_helper::call('bluecollardefinition.list', array('query' => $query, 'fields' => $fields));
	}
}

namespace cloudflow\bluecollardefinition
{
	function list_with_options($query, $order_by, $fields, $options)
	{
		return \cloudflow\api_helper::call('bluecollardefinition.list_with_options', array('query' => $query, 'order_by' => $order_by, 'fields' => $fields, 'options' => $options));
	}
}

namespace cloudflow\bluecollardefinition
{
	function update($data)
	{
		return \cloudflow\api_helper::call('bluecollardefinition.update', array('data' => $data));
	}
}

namespace cloudflow\bluecollardefinition
{
	function upload($contents)
	{
		return \cloudflow\api_helper::call('bluecollardefinition.upload', array('contents' => $contents));
	}
}

namespace cloudflow\hub
{
}

namespace cloudflow\hub
{
	function abort_jacket($jacket_id, $immediate_kill)
	{
		return \cloudflow\api_helper::call('hub.abort_jacket', array('jacket_id' => $jacket_id, 'immediate_kill' => $immediate_kill));
	}
}

namespace cloudflow\hub
{
	function abort_workable($workable_id, $immediate_kill)
	{
		return \cloudflow\api_helper::call('hub.abort_workable', array('workable_id' => $workable_id, 'immediate_kill' => $immediate_kill));
	}
}

namespace cloudflow\hub
{
	function change_workable_priority($workable_id, $priority)
	{
		return \cloudflow\api_helper::call('hub.change_workable_priority', array('workable_id' => $workable_id, 'priority' => $priority));
	}
}

namespace cloudflow\hub
{
	function check_waiting_room_of_workable($workable_id, $collar, $node_id, $connector)
	{
		return \cloudflow\api_helper::call('hub.check_waiting_room_of_workable', array('workable_id' => $workable_id, 'collar' => $collar, 'node_id' => $node_id, 'connector' => $connector));
	}
}

namespace cloudflow\hub
{
	function continue_workable_with_options($workable_id, $node_name, $to_connector, $options)
	{
		return \cloudflow\api_helper::call('hub.continue_workable_with_options', array('workable_id' => $workable_id, 'node_name' => $node_name, 'to_connector' => $to_connector, 'options' => $options));
	}
}

namespace cloudflow\hub
{
	function continue_workable($workable_id, $node_name, $to_connector)
	{
		return \cloudflow\api_helper::call('hub.continue_workable', array('workable_id' => $workable_id, 'node_name' => $node_name, 'to_connector' => $to_connector));
	}
}

namespace cloudflow\hub
{
	function continue_workable_with_variables($workable_id, $node_name, $to_connector, $variables)
	{
		return \cloudflow\api_helper::call('hub.continue_workable_with_variables', array('workable_id' => $workable_id, 'node_name' => $node_name, 'to_connector' => $to_connector, 'variables' => $variables));
	}
}

namespace cloudflow\hub
{
	function continue_workable_from_kiosk($workable_id, $node_id, $to_connector, $files, $variables)
	{
		return \cloudflow\api_helper::call('hub.continue_workable_from_kiosk', array('workable_id' => $workable_id, 'node_id' => $node_id, 'to_connector' => $to_connector, 'files' => $files, 'variables' => $variables));
	}
}

namespace cloudflow\hub
{
	function continue_workable_from_kiosk_with_options($workable_id, $node_id, $to_connector, $options)
	{
		return \cloudflow\api_helper::call('hub.continue_workable_from_kiosk_with_options', array('workable_id' => $workable_id, 'node_id' => $node_id, 'to_connector' => $to_connector, 'options' => $options));
	}
}

namespace cloudflow\hub
{
	function cleanup_jacket($jacket_id, $whitepaper_id)
	{
		return \cloudflow\api_helper::call('hub.cleanup_jacket', array('jacket_id' => $jacket_id, 'whitepaper_id' => $whitepaper_id));
	}
}

namespace cloudflow\hub
{
	function create_jacket($jacket_name)
	{
		return \cloudflow\api_helper::call('hub.create_jacket', array('jacket_name' => $jacket_name));
	}
}

namespace cloudflow\hub
{
	function create_jacket_with_variables($jacket_name, $variables)
	{
		return \cloudflow\api_helper::call('hub.create_jacket_with_variables', array('jacket_name' => $jacket_name, 'variables' => $variables));
	}
}

namespace cloudflow\hub
{
	function get_jacket_actions($jacket_id)
	{
		return \cloudflow\api_helper::call('hub.get_jacket_actions', array('jacket_id' => $jacket_id));
	}
}

namespace cloudflow\hub
{
	function get_overview_with_options($query, $options)
	{
		return \cloudflow\api_helper::call('hub.get_overview_with_options', array('query' => $query, 'options' => $options));
	}
}

namespace cloudflow\hub
{
	function get_overview($query, $previous_timestamp)
	{
		return \cloudflow\api_helper::call('hub.get_overview', array('query' => $query, 'previous_timestamp' => $previous_timestamp));
	}
}

namespace cloudflow\hub
{
	function get_reference_details($references)
	{
		return \cloudflow\api_helper::call('hub.get_reference_details', array('references' => $references));
	}
}

namespace cloudflow\hub
{
	function get_variables_from_jacket($jacket_id, $variables)
	{
		return \cloudflow\api_helper::call('hub.get_variables_from_jacket', array('jacket_id' => $jacket_id, 'variables' => $variables));
	}
}

namespace cloudflow\hub
{
	function get_variables_from_workable($workable_id, $variables)
	{
		return \cloudflow\api_helper::call('hub.get_variables_from_workable', array('workable_id' => $workable_id, 'variables' => $variables));
	}
}

namespace cloudflow\hub
{
	function get_waiting_room_of_workable($workable_id)
	{
		return \cloudflow\api_helper::call('hub.get_waiting_room_of_workable', array('workable_id' => $workable_id));
	}
}

namespace cloudflow\hub
{
	function get_whitepaper_input_options($whitepaper_name, $input_name)
	{
		return \cloudflow\api_helper::call('hub.get_whitepaper_input_options', array('whitepaper_name' => $whitepaper_name, 'input_name' => $input_name));
	}
}

namespace cloudflow\hub
{
	function get_whitepaper_input_options_data($whitepaper_name, $input_name, $data, $files)
	{
		return \cloudflow\api_helper::call('hub.get_whitepaper_input_options_data', array('whitepaper_name' => $whitepaper_name, 'input_name' => $input_name, 'data' => $data, 'files' => $files));
	}
}

namespace cloudflow\hub
{
	function get_whitepaper_inputs($options)
	{
		return \cloudflow\api_helper::call('hub.get_whitepaper_inputs', array('options' => $options));
	}
}

namespace cloudflow\hub
{
	function get_workable_hold_options_with_options($workable_id, $node_id, $options)
	{
		return \cloudflow\api_helper::call('hub.get_workable_hold_options_with_options', array('workable_id' => $workable_id, 'node_id' => $node_id, 'options' => $options));
	}
}

namespace cloudflow\hub
{
	function get_workable_hold_options($workable_id, $node_id)
	{
		return \cloudflow\api_helper::call('hub.get_workable_hold_options', array('workable_id' => $workable_id, 'node_id' => $node_id));
	}
}

namespace cloudflow\hub
{
	function get_workable_hold_options_data($workable_id, $node_id, $data)
	{
		return \cloudflow\api_helper::call('hub.get_workable_hold_options_data', array('workable_id' => $workable_id, 'node_id' => $node_id, 'data' => $data));
	}
}

namespace cloudflow\hub
{
	function move_uploaded_files($urls, $whitepaper_name, $input_name)
	{
		return \cloudflow\api_helper::call('hub.move_uploaded_files', array('urls' => $urls, 'whitepaper_name' => $whitepaper_name, 'input_name' => $input_name));
	}
}

namespace cloudflow\hub
{
	function poll_for_workable_result($workable_id, $time_out)
	{
		return \cloudflow\api_helper::call('hub.poll_for_workable_result', array('workable_id' => $workable_id, 'time_out' => $time_out));
	}
}

namespace cloudflow\hub
{
	function prepare_jacket_rerun($whitepaper_name, $input_name, $jacket_id, $workable_id)
	{
		return \cloudflow\api_helper::call('hub.prepare_jacket_rerun', array('whitepaper_name' => $whitepaper_name, 'input_name' => $input_name, 'jacket_id' => $jacket_id, 'workable_id' => $workable_id));
	}
}

namespace cloudflow\hub
{
	function process_from_whitepaper_with_options($whitepaper_name, $input_name, $options)
	{
		return \cloudflow\api_helper::call('hub.process_from_whitepaper_with_options', array('whitepaper_name' => $whitepaper_name, 'input_name' => $input_name, 'options' => $options));
	}
}

namespace cloudflow\hub
{
	function process_from_whitepaper($whitepaper_name, $input_name, $time_out)
	{
		return \cloudflow\api_helper::call('hub.process_from_whitepaper', array('whitepaper_name' => $whitepaper_name, 'input_name' => $input_name, 'time_out' => $time_out));
	}
}

namespace cloudflow\hub
{
	function process_from_whitepaper_with_variables($whitepaper_name, $input_name, $variables, $time_out)
	{
		return \cloudflow\api_helper::call('hub.process_from_whitepaper_with_variables', array('whitepaper_name' => $whitepaper_name, 'input_name' => $input_name, 'variables' => $variables, 'time_out' => $time_out));
	}
}

namespace cloudflow\hub
{
	function process_from_whitepaper_with_files_and_variables($whitepaper_name, $input_name, $files, $variables, $time_out)
	{
		return \cloudflow\api_helper::call('hub.process_from_whitepaper_with_files_and_variables', array('whitepaper_name' => $whitepaper_name, 'input_name' => $input_name, 'files' => $files, 'variables' => $variables, 'time_out' => $time_out));
	}
}

namespace cloudflow\hub
{
	function start_from_whitepaper_with_options($whitepaper_name, $input_name, $options)
	{
		return \cloudflow\api_helper::call('hub.start_from_whitepaper_with_options', array('whitepaper_name' => $whitepaper_name, 'input_name' => $input_name, 'options' => $options));
	}
}

namespace cloudflow\hub
{
	function start_from_whitepaper($whitepaper_name, $input_name)
	{
		return \cloudflow\api_helper::call('hub.start_from_whitepaper', array('whitepaper_name' => $whitepaper_name, 'input_name' => $input_name));
	}
}

namespace cloudflow\hub
{
	function start_from_whitepaper_with_variables($whitepaper_name, $input_name, $variables)
	{
		return \cloudflow\api_helper::call('hub.start_from_whitepaper_with_variables', array('whitepaper_name' => $whitepaper_name, 'input_name' => $input_name, 'variables' => $variables));
	}
}

namespace cloudflow\hub
{
	function start_from_whitepaper_with_files_and_variables($whitepaper_name, $input_name, $files, $variables)
	{
		return \cloudflow\api_helper::call('hub.start_from_whitepaper_with_files_and_variables', array('whitepaper_name' => $whitepaper_name, 'input_name' => $input_name, 'files' => $files, 'variables' => $variables));
	}
}

namespace cloudflow\jacket
{
}

namespace cloudflow\jacket
{
	function count($query, $options)
	{
		return \cloudflow\api_helper::call('jacket.count', array('query' => $query, 'options' => $options));
	}
}

namespace cloudflow\jacket
{
	function create($data)
	{
		return \cloudflow\api_helper::call('jacket.create', array('data' => $data));
	}
}

namespace cloudflow\jacket
{
	function delete($id)
	{
		return \cloudflow\api_helper::call('jacket.delete', array('id' => $id));
	}
}

namespace cloudflow\jacket
{
	function delete_multiple($ids)
	{
		return \cloudflow\api_helper::call('jacket.delete_multiple', array('ids' => $ids));
	}
}

namespace cloudflow\jacket
{
	function delete_by_query($query, $options)
	{
		return \cloudflow\api_helper::call('jacket.delete_by_query', array('query' => $query, 'options' => $options));
	}
}

namespace cloudflow\jacket
{
	function download($id)
	{
		return \cloudflow\api_helper::call('jacket.download', array('id' => $id));
	}
}

namespace cloudflow\jacket
{
	function get($id)
	{
		return \cloudflow\api_helper::call('jacket.get', array('id' => $id));
	}
}

namespace cloudflow\jacket
{
	function list_all($query, $fields)
	{
		return \cloudflow\api_helper::call('jacket.list', array('query' => $query, 'fields' => $fields));
	}
}

namespace cloudflow\jacket
{
	function list_with_options($query, $order_by, $fields, $options)
	{
		return \cloudflow\api_helper::call('jacket.list_with_options', array('query' => $query, 'order_by' => $order_by, 'fields' => $fields, 'options' => $options));
	}
}

namespace cloudflow\jacket
{
	function update($data)
	{
		return \cloudflow\api_helper::call('jacket.update', array('data' => $data));
	}
}

namespace cloudflow\valuecomposer
{
}

namespace cloudflow\valuecomposer
{
	function count($query, $options)
	{
		return \cloudflow\api_helper::call('valuecomposer.count', array('query' => $query, 'options' => $options));
	}
}

namespace cloudflow\valuecomposer
{
	function create($data)
	{
		return \cloudflow\api_helper::call('valuecomposer.create', array('data' => $data));
	}
}

namespace cloudflow\valuecomposer
{
	function delete($id)
	{
		return \cloudflow\api_helper::call('valuecomposer.delete', array('id' => $id));
	}
}

namespace cloudflow\valuecomposer
{
	function delete_multiple($ids)
	{
		return \cloudflow\api_helper::call('valuecomposer.delete_multiple', array('ids' => $ids));
	}
}

namespace cloudflow\valuecomposer
{
	function delete_by_query($query, $options)
	{
		return \cloudflow\api_helper::call('valuecomposer.delete_by_query', array('query' => $query, 'options' => $options));
	}
}

namespace cloudflow\valuecomposer
{
	function download($id)
	{
		return \cloudflow\api_helper::call('valuecomposer.download', array('id' => $id));
	}
}

namespace cloudflow\valuecomposer
{
	function get($id)
	{
		return \cloudflow\api_helper::call('valuecomposer.get', array('id' => $id));
	}
}

namespace cloudflow\valuecomposer
{
	function list_all($query, $fields)
	{
		return \cloudflow\api_helper::call('valuecomposer.list', array('query' => $query, 'fields' => $fields));
	}
}

namespace cloudflow\valuecomposer
{
	function list_with_options($query, $order_by, $fields, $options)
	{
		return \cloudflow\api_helper::call('valuecomposer.list_with_options', array('query' => $query, 'order_by' => $order_by, 'fields' => $fields, 'options' => $options));
	}
}

namespace cloudflow\valuecomposer
{
	function update($data)
	{
		return \cloudflow\api_helper::call('valuecomposer.update', array('data' => $data));
	}
}

namespace cloudflow\whitepaper
{
}

namespace cloudflow\whitepaper
{
	function count($query, $options)
	{
		return \cloudflow\api_helper::call('whitepaper.count', array('query' => $query, 'options' => $options));
	}
}

namespace cloudflow\whitepaper
{
	function get_copy_of($id)
	{
		return \cloudflow\api_helper::call('whitepaper.get_copy_of', array('id' => $id));
	}
}

namespace cloudflow\whitepaper
{
	function get($id)
	{
		return \cloudflow\api_helper::call('whitepaper.get', array('id' => $id));
	}
}

namespace cloudflow\whitepaper
{
	function list_all($query, $fields)
	{
		return \cloudflow\api_helper::call('whitepaper.list', array('query' => $query, 'fields' => $fields));
	}
}

namespace cloudflow\whitepaper
{
	function list_with_options($query, $order_by, $fields, $options)
	{
		return \cloudflow\api_helper::call('whitepaper.list_with_options', array('query' => $query, 'order_by' => $order_by, 'fields' => $fields, 'options' => $options));
	}
}

namespace cloudflow\whitepaper
{
	function remove_keys($id, $keys)
	{
		return \cloudflow\api_helper::call('whitepaper.remove_keys', array('id' => $id, 'keys' => $keys));
	}
}

namespace cloudflow\whitepaper
{
	function remove_keys_by_query($query, $keys, $options)
	{
		return \cloudflow\api_helper::call('whitepaper.remove_keys_by_query', array('query' => $query, 'keys' => $keys, 'options' => $options));
	}
}

namespace cloudflow\whitepaper
{
	function set_keys($id, $key_data)
	{
		return \cloudflow\api_helper::call('whitepaper.set_keys', array('id' => $id, 'key_data' => $key_data));
	}
}

namespace cloudflow\whitepaper
{
	function set_keys_by_query($query, $key_data, $options)
	{
		return \cloudflow\api_helper::call('whitepaper.set_keys_by_query', array('query' => $query, 'key_data' => $key_data, 'options' => $options));
	}
}

namespace cloudflow\whitepaper
{
	function create($data)
	{
		return \cloudflow\api_helper::call('whitepaper.create', array('data' => $data));
	}
}

namespace cloudflow\whitepaper
{
	function create_from_template($template_id)
	{
		return \cloudflow\api_helper::call('whitepaper.create_from_template', array('template_id' => $template_id));
	}
}

namespace cloudflow\whitepaper
{
	function delete($id)
	{
		return \cloudflow\api_helper::call('whitepaper.delete', array('id' => $id));
	}
}

namespace cloudflow\whitepaper
{
	function delete_multiple($ids)
	{
		return \cloudflow\api_helper::call('whitepaper.delete_multiple', array('ids' => $ids));
	}
}

namespace cloudflow\whitepaper
{
	function delete_by_query($query, $options)
	{
		return \cloudflow\api_helper::call('whitepaper.delete_by_query', array('query' => $query, 'options' => $options));
	}
}

namespace cloudflow\whitepaper
{
	function download($id)
	{
		return \cloudflow\api_helper::call('whitepaper.download', array('id' => $id));
	}
}

namespace cloudflow\whitepaper
{
	function evaluate_value_composer($composers)
	{
		return \cloudflow\api_helper::call('whitepaper.evaluate_value_composer', array('composers' => $composers));
	}
}

namespace cloudflow\whitepaper
{
	function get_sub_flow_parameters($whitepaper_name, $sub_flow_name)
	{
		return \cloudflow\api_helper::call('whitepaper.get_sub_flow_parameters', array('whitepaper_name' => $whitepaper_name, 'sub_flow_name' => $sub_flow_name));
	}
}

namespace cloudflow\whitepaper
{
	function get_template_parameters($id, $template_id)
	{
		return \cloudflow\api_helper::call('whitepaper.get_template_parameters', array('id' => $id, 'template_id' => $template_id));
	}
}

namespace cloudflow\whitepaper
{
	function get_value_composer_editor_configuration($context)
	{
		return \cloudflow\api_helper::call('whitepaper.get_value_composer_editor_configuration', array('context' => $context));
	}
}

namespace cloudflow\whitepaper
{
	function update($data)
	{
		return \cloudflow\api_helper::call('whitepaper.update', array('data' => $data));
	}
}

namespace cloudflow\whitepaper
{
	function update_template_parameters($id, $parameters, $template_id)
	{
		return \cloudflow\api_helper::call('whitepaper.update_template_parameters', array('id' => $id, 'parameters' => $parameters, 'template_id' => $template_id));
	}
}

namespace cloudflow\whitepaper
{
	function upload($contents)
	{
		return \cloudflow\api_helper::call('whitepaper.upload', array('contents' => $contents));
	}
}

namespace cloudflow\workable
{
}

namespace cloudflow\workable
{
	function count($query, $options)
	{
		return \cloudflow\api_helper::call('workable.count', array('query' => $query, 'options' => $options));
	}
}

namespace cloudflow\workable
{
	function create($data)
	{
		return \cloudflow\api_helper::call('workable.create', array('data' => $data));
	}
}

namespace cloudflow\workable
{
	function delete($id)
	{
		return \cloudflow\api_helper::call('workable.delete', array('id' => $id));
	}
}

namespace cloudflow\workable
{
	function delete_multiple($ids)
	{
		return \cloudflow\api_helper::call('workable.delete_multiple', array('ids' => $ids));
	}
}

namespace cloudflow\workable
{
	function delete_by_query($query, $options)
	{
		return \cloudflow\api_helper::call('workable.delete_by_query', array('query' => $query, 'options' => $options));
	}
}

namespace cloudflow\workable
{
	function download($id)
	{
		return \cloudflow\api_helper::call('workable.download', array('id' => $id));
	}
}

namespace cloudflow\workable
{
	function get($id)
	{
		return \cloudflow\api_helper::call('workable.get', array('id' => $id));
	}
}

namespace cloudflow\workable
{
	function list_all($query, $fields)
	{
		return \cloudflow\api_helper::call('workable.list', array('query' => $query, 'fields' => $fields));
	}
}

namespace cloudflow\workable
{
	function list_with_options($query, $order_by, $fields, $options)
	{
		return \cloudflow\api_helper::call('workable.list_with_options', array('query' => $query, 'order_by' => $order_by, 'fields' => $fields, 'options' => $options));
	}
}

namespace cloudflow\workable
{
	function update($data)
	{
		return \cloudflow\api_helper::call('workable.update', array('data' => $data));
	}
}

namespace cloudflow\workable
{
	function abort($id, $immediate_kill)
	{
		return \cloudflow\api_helper::call('workable.abort', array('id' => $id, 'immediate_kill' => $immediate_kill));
	}
}

namespace cloudflow\workable
{
	function get_executed_parameters_for_node($id, $node)
	{
		return \cloudflow\api_helper::call('workable.get_executed_parameters_for_node', array('id' => $id, 'node' => $node));
	}
}

namespace cloudflow\workable
{
	function get_merged_variables($id)
	{
		return \cloudflow\api_helper::call('workable.get_merged_variables', array('id' => $id));
	}
}

namespace cloudflow\workable
{
	function get_messages($id, $severity)
	{
		return \cloudflow\api_helper::call('workable.get_messages', array('id' => $id, 'severity' => $severity));
	}
}

namespace cloudflow\workable
{
	function get_messages_for_node($id, $node, $severity)
	{
		return \cloudflow\api_helper::call('workable.get_messages_for_node', array('id' => $id, 'node' => $node, 'severity' => $severity));
	}
}

namespace cloudflow\workable
{
	function get_original_parameters_for_node($id, $node)
	{
		return \cloudflow\api_helper::call('workable.get_original_parameters_for_node', array('id' => $id, 'node' => $node));
	}
}

namespace cloudflow\workable
{
	function get_output_for_node($id, $node)
	{
		return \cloudflow\api_helper::call('workable.get_output_for_node', array('id' => $id, 'node' => $node));
	}
}

namespace cloudflow\workable
{
	function get_progress($id)
	{
		return \cloudflow\api_helper::call('workable.get_progress', array('id' => $id));
	}
}

namespace cloudflow\workable
{
	function get_resolved_parameters_for_node($id, $node)
	{
		return \cloudflow\api_helper::call('workable.get_resolved_parameters_for_node', array('id' => $id, 'node' => $node));
	}
}

namespace cloudflow\workable
{
	function move($id, $from_node_id, $from_connector, $to_node_id, $to_connector)
	{
		return \cloudflow\api_helper::call('workable.move', array('id' => $id, 'from_node_id' => $from_node_id, 'from_connector' => $from_connector, 'to_node_id' => $to_node_id, 'to_connector' => $to_connector));
	}
}

namespace cloudflow\approval
{
}

namespace cloudflow\approval
{
	function count($query, $options)
	{
		return \cloudflow\api_helper::call('approval.count', array('query' => $query, 'options' => $options));
	}
}

namespace cloudflow\approval
{
	function create($data)
	{
		return \cloudflow\api_helper::call('approval.create', array('data' => $data));
	}
}

namespace cloudflow\approval
{
	function delete($id)
	{
		return \cloudflow\api_helper::call('approval.delete', array('id' => $id));
	}
}

namespace cloudflow\approval
{
	function delete_multiple($ids)
	{
		return \cloudflow\api_helper::call('approval.delete_multiple', array('ids' => $ids));
	}
}

namespace cloudflow\approval
{
	function delete_by_query($query, $options)
	{
		return \cloudflow\api_helper::call('approval.delete_by_query', array('query' => $query, 'options' => $options));
	}
}

namespace cloudflow\approval
{
	function get($id)
	{
		return \cloudflow\api_helper::call('approval.get', array('id' => $id));
	}
}

namespace cloudflow\approval
{
	function list_all($query, $fields)
	{
		return \cloudflow\api_helper::call('approval.list', array('query' => $query, 'fields' => $fields));
	}
}

namespace cloudflow\approval
{
	function list_with_options($query, $order_by, $fields, $options)
	{
		return \cloudflow\api_helper::call('approval.list_with_options', array('query' => $query, 'order_by' => $order_by, 'fields' => $fields, 'options' => $options));
	}
}

namespace cloudflow\approval
{
	function remove_keys($id, $keys)
	{
		return \cloudflow\api_helper::call('approval.remove_keys', array('id' => $id, 'keys' => $keys));
	}
}

namespace cloudflow\approval
{
	function remove_keys_by_query($query, $keys, $options)
	{
		return \cloudflow\api_helper::call('approval.remove_keys_by_query', array('query' => $query, 'keys' => $keys, 'options' => $options));
	}
}

namespace cloudflow\approval
{
	function set_keys($id, $key_data)
	{
		return \cloudflow\api_helper::call('approval.set_keys', array('id' => $id, 'key_data' => $key_data));
	}
}

namespace cloudflow\approval
{
	function set_keys_by_query($query, $key_data, $options)
	{
		return \cloudflow\api_helper::call('approval.set_keys_by_query', array('query' => $query, 'key_data' => $key_data, 'options' => $options));
	}
}

namespace cloudflow\approval
{
	function update($data)
	{
		return \cloudflow\api_helper::call('approval.update', array('data' => $data));
	}
}

namespace cloudflow\approval
{
	function assess_with_options($approval_id, $user_email, $assessment, $options)
	{
		return \cloudflow\api_helper::call('approval.assess_with_options', array('approval_id' => $approval_id, 'user_email' => $user_email, 'assessment' => $assessment, 'options' => $options));
	}
}

namespace cloudflow\approval
{
	function assess($approval_id, $user_email, $assessment)
	{
		return \cloudflow\api_helper::call('approval.assess', array('approval_id' => $approval_id, 'user_email' => $user_email, 'assessment' => $assessment));
	}
}

namespace cloudflow\approval
{
	function assess_from_workable_with_options($workable_id, $assessment, $options)
	{
		return \cloudflow\api_helper::call('approval.assess_from_workable_with_options', array('workable_id' => $workable_id, 'assessment' => $assessment, 'options' => $options));
	}
}

namespace cloudflow\approval
{
	function assess_from_workable($workable_id, $assessment)
	{
		return \cloudflow\api_helper::call('approval.assess_from_workable', array('workable_id' => $workable_id, 'assessment' => $assessment));
	}
}

namespace cloudflow\approval
{
	function cancel($approval_id)
	{
		return \cloudflow\api_helper::call('approval.cancel', array('approval_id' => $approval_id));
	}
}

namespace cloudflow\approval
{
	function cancel_from_workable($workable_id)
	{
		return \cloudflow\api_helper::call('approval.cancel_from_workable', array('workable_id' => $workable_id));
	}
}

namespace cloudflow\approval
{
	function delegate($approval_id, $user_email, $delegate_emails, $mode)
	{
		return \cloudflow\api_helper::call('approval.delegate', array('approval_id' => $approval_id, 'user_email' => $user_email, 'delegate_emails' => $delegate_emails, 'mode' => $mode));
	}
}

namespace cloudflow\approval
{
	function delegate_from_workable($workable_id, $delegate_emails, $mode)
	{
		return \cloudflow\api_helper::call('approval.delegate_from_workable', array('workable_id' => $workable_id, 'delegate_emails' => $delegate_emails, 'mode' => $mode));
	}
}

namespace cloudflow\approval
{
	function delete_by_approval_id($approval_id)
	{
		return \cloudflow\api_helper::call('approval.delete_by_approval_id', array('approval_id' => $approval_id));
	}
}

namespace cloudflow\approval
{
	function force($approval_id, $assessment)
	{
		return \cloudflow\api_helper::call('approval.force', array('approval_id' => $approval_id, 'assessment' => $assessment));
	}
}

namespace cloudflow\approval
{
	function force_from_workable($workable_id, $assessment)
	{
		return \cloudflow\api_helper::call('approval.force_from_workable', array('workable_id' => $workable_id, 'assessment' => $assessment));
	}
}

namespace cloudflow\approval
{
	function get_approval_id_from_workable($workable_id)
	{
		return \cloudflow\api_helper::call('approval.get_approval_id_from_workable', array('workable_id' => $workable_id));
	}
}

namespace cloudflow\approval
{
	function get_assessment($approval_id)
	{
		return \cloudflow\api_helper::call('approval.get_assessment', array('approval_id' => $approval_id));
	}
}

namespace cloudflow\approval
{
	function get_overview($approval_id, $flatten_iterations, $inline_sub_approvals)
	{
		return \cloudflow\api_helper::call('approval.get_overview', array('approval_id' => $approval_id, 'flatten_iterations' => $flatten_iterations, 'inline_sub_approvals' => $inline_sub_approvals));
	}
}

namespace cloudflow\approval
{
	function get_overview_by_reference($reference, $flatten_iterations, $inline_sub_approvals)
	{
		return \cloudflow\api_helper::call('approval.get_overview_by_reference', array('reference' => $reference, 'flatten_iterations' => $flatten_iterations, 'inline_sub_approvals' => $inline_sub_approvals));
	}
}

namespace cloudflow\approval
{
	function get_participant_assessment($approval_id, $user_email)
	{
		return \cloudflow\api_helper::call('approval.get_participant_assessment', array('approval_id' => $approval_id, 'user_email' => $user_email));
	}
}

namespace cloudflow\approval
{
	function get_participant_assessment_by_url($url, $user_email)
	{
		return \cloudflow\api_helper::call('approval.get_participant_assessment_by_url', array('url' => $url, 'user_email' => $user_email));
	}
}

namespace cloudflow\approval
{
	function get_participant_assessment_by_asset_id($asset_id, $user_email)
	{
		return \cloudflow\api_helper::call('approval.get_participant_assessment_by_asset_id', array('asset_id' => $asset_id, 'user_email' => $user_email));
	}
}

namespace cloudflow\approval
{
	function manage_participants($approval_id, $manage_emails, $mode)
	{
		return \cloudflow\api_helper::call('approval.manage_participants', array('approval_id' => $approval_id, 'manage_emails' => $manage_emails, 'mode' => $mode));
	}
}

namespace cloudflow\approval
{
	function remove_by_reference($reference)
	{
		return \cloudflow\api_helper::call('approval.remove_by_reference', array('reference' => $reference));
	}
}

namespace cloudflow\approval
{
	function remove_stale_records()
	{
		return \cloudflow\api_helper::call('approval.remove_stale_records', array());
	}
}

namespace cloudflow\approval
{
	function start($whitepaper_name, $input_name, $files, $variables)
	{
		return \cloudflow\api_helper::call('approval.start', array('whitepaper_name' => $whitepaper_name, 'input_name' => $input_name, 'files' => $files, 'variables' => $variables));
	}
}

namespace cloudflow\approval_whitepaper_proxy
{
}

namespace cloudflow\approval_whitepaper_proxy
{
	function add($data)
	{
		return \cloudflow\api_helper::call('approval_whitepaper_proxy.add', array('data' => $data));
	}
}

namespace cloudflow\approval_whitepaper_proxy
{
	function delete($id)
	{
		return \cloudflow\api_helper::call('approval_whitepaper_proxy.delete', array('id' => $id));
	}
}

namespace cloudflow\approval_whitepaper_proxy
{
	function delete_multiple($ids)
	{
		return \cloudflow\api_helper::call('approval_whitepaper_proxy.delete_multiple', array('ids' => $ids));
	}
}

namespace cloudflow\approval_whitepaper_proxy
{
	function delete_by_query($query, $options)
	{
		return \cloudflow\api_helper::call('approval_whitepaper_proxy.delete_by_query', array('query' => $query, 'options' => $options));
	}
}

namespace cloudflow\approval_whitepaper_proxy
{
	function get($id)
	{
		return \cloudflow\api_helper::call('approval_whitepaper_proxy.get', array('id' => $id));
	}
}

namespace cloudflow\approval_whitepaper_proxy
{
	function list_all()
	{
		return \cloudflow\api_helper::call('approval_whitepaper_proxy.list', array());
	}
}

namespace cloudflow\approval_whitepaper_proxy
{
	function update($id, $data)
	{
		return \cloudflow\api_helper::call('approval_whitepaper_proxy.update', array('id' => $id, 'data' => $data));
	}
}

namespace cloudflow\printplanner
{
}

namespace cloudflow\printplanner
{
	function create_pdf($layout, $output)
	{
		return \cloudflow\api_helper::call('printplanner.create_pdf', array('layout' => $layout, 'output' => $output));
	}
}

namespace cloudflow\printplanner
{
	function create_cheatsheet_pdf($layout, $output, $font_size)
	{
		return \cloudflow\api_helper::call('printplanner.create_cheatsheet_pdf', array('layout' => $layout, 'output' => $output, 'font_size' => $font_size));
	}
}

namespace cloudflow\printplanner
{
	function create_heaford_mounting_pdf($layout, $output, $job, $options)
	{
		return \cloudflow\api_helper::call('printplanner.create_heaford_mounting_pdf', array('layout' => $layout, 'output' => $output, 'job' => $job, 'options' => $options));
	}
}

namespace cloudflow\printplanner
{
	function create_drl_mounting_pdf($layout, $output, $job, $options)
	{
		return \cloudflow\api_helper::call('printplanner.create_drl_mounting_pdf', array('layout' => $layout, 'output' => $output, 'job' => $job, 'options' => $options));
	}
}

namespace cloudflow\printplanner
{
	function create_mom($layout, $output, $job, $options, $export_patch_surfaces)
	{
		return \cloudflow\api_helper::call('printplanner.create_mom', array('layout' => $layout, 'output' => $output, 'job' => $job, 'options' => $options, 'export_patch_surfaces' => $export_patch_surfaces));
	}
}

namespace cloudflow\printplanner
{
	function bin_pack($layout, $h_margin, $v_margin, $exclude_patches, $gutter_margin, $start_bottom)
	{
		return \cloudflow\api_helper::call('printplanner.bin_pack', array('layout' => $layout, 'h_margin' => $h_margin, 'v_margin' => $v_margin, 'exclude_patches' => $exclude_patches, 'gutter_margin' => $gutter_margin, 'start_bottom' => $start_bottom));
	}
}

namespace cloudflow\printplanner
{
	function bin_pack_with_options($layout, $h_margin, $v_margin, $exclude_patches, $gutter_margin, $start_bottom, $options)
	{
		return \cloudflow\api_helper::call('printplanner.bin_pack_with_options', array('layout' => $layout, 'h_margin' => $h_margin, 'v_margin' => $v_margin, 'exclude_patches' => $exclude_patches, 'gutter_margin' => $gutter_margin, 'start_bottom' => $start_bottom, 'options' => $options));
	}
}

namespace cloudflow\printplanner
{
	function detect_patches($layout, $url, $horizontalmargin, $verticalmargin)
	{
		return \cloudflow\api_helper::call('printplanner.detect_patches', array('layout' => $layout, 'url' => $url, 'horizontalmargin' => $horizontalmargin, 'verticalmargin' => $verticalmargin));
	}
}

namespace cloudflow\printplanner
{
	function detect_full_patch($layout, $url)
	{
		return \cloudflow\api_helper::call('printplanner.detect_full_patch', array('layout' => $layout, 'url' => $url));
	}
}

namespace cloudflow\printplanner
{
	function detect_zero_patches($url)
	{
		return \cloudflow\api_helper::call('printplanner.detect_zero_patches', array('url' => $url));
	}
}

namespace cloudflow\printplanner
{
	function layout_to_pdf($layout, $data, $pdf, $overwrite)
	{
		return \cloudflow\api_helper::call('printplanner.layout_to_pdf', array('layout' => $layout, 'data' => $data, 'pdf' => $pdf, 'overwrite' => $overwrite));
	}
}

namespace cloudflow\printplanner
{
	function layout_to_tiff($layout, $data, $tiff, $overwrite, $options)
	{
		return \cloudflow\api_helper::call('printplanner.layout_to_tiff', array('layout' => $layout, 'data' => $data, 'tiff' => $tiff, 'overwrite' => $overwrite, 'options' => $options));
	}
}

namespace cloudflow\printplanner
{
	function create_jdf($layout, $output, $flavour)
	{
		return \cloudflow\api_helper::call('printplanner.create_jdf', array('layout' => $layout, 'output' => $output, 'flavour' => $flavour));
	}
}

namespace cloudflow\printplanner
{
	function decorate_pdf($file, $decorate, $data, $decorated_file, $overwrite)
	{
		return \cloudflow\api_helper::call('printplanner.decorate_pdf', array('file' => $file, 'decorate' => $decorate, 'data' => $data, 'decorated_file' => $decorated_file, 'overwrite' => $overwrite));
	}
}

namespace cloudflow\printplanner
{
	function install_patchplanner($application_paths)
	{
		return \cloudflow\api_helper::call('printplanner.install_patchplanner', array('application_paths' => $application_paths));
	}
}

namespace cloudflow\printplanner
{
	function check_patchplanner_install($folders)
	{
		return \cloudflow\api_helper::call('printplanner.check_patchplanner_install', array('folders' => $folders));
	}
}

namespace cloudflow\printplanner
{
	function get_patch_placement_info($jobs_path, $sheets_path)
	{
		return \cloudflow\api_helper::call('printplanner.get_patch_placement_info', array('jobs_path' => $jobs_path, 'sheets_path' => $sheets_path));
	}
}

namespace cloudflow\printplanner
{
	function archive_jobs_and_sheets($jobs_path, $sheets_path, $jobs_archive_path, $sheets_archive_path, $timeout)
	{
		return \cloudflow\api_helper::call('printplanner.archive_jobs_and_sheets', array('jobs_path' => $jobs_path, 'sheets_path' => $sheets_path, 'jobs_archive_path' => $jobs_archive_path, 'sheets_archive_path' => $sheets_archive_path, 'timeout' => $timeout));
	}
}

namespace cloudflow\printplanner
{
	function invalidate_cache($cloudflow_path)
	{
		return \cloudflow\api_helper::call('printplanner.invalidate_cache', array('cloudflow_path' => $cloudflow_path));
	}
}

namespace cloudflow\printplanner
{
	function mom_file_exists($mom_file, $mom_path)
	{
		return \cloudflow\api_helper::call('printplanner.mom_file_exists', array('mom_file' => $mom_file, 'mom_path' => $mom_path));
	}
}

namespace cloudflow\printplanner
{
	function install_printplanner()
	{
		return \cloudflow\api_helper::call('printplanner.install_printplanner', array());
	}
}

namespace cloudflow\printplanner
{
	function create_mirror_mounting_pdf($layout, $output, $job, $die_separation, $distortion)
	{
		return \cloudflow\api_helper::call('printplanner.create_mirror_mounting_pdf', array('layout' => $layout, 'output' => $output, 'job' => $job, 'die_separation' => $die_separation, 'distortion' => $distortion));
	}
}

namespace cloudflow\printplanner
{
	function create_drill_mounting_pdf($layout, $output, $job, $die_separation, $distortion)
	{
		return \cloudflow\api_helper::call('printplanner.create_drill_mounting_pdf', array('layout' => $layout, 'output' => $output, 'job' => $job, 'die_separation' => $die_separation, 'distortion' => $distortion));
	}
}

namespace cloudflow\estimation
{
}

namespace cloudflow\estimation
{
	function parceling($algorithm, $input, $options)
	{
		return \cloudflow\api_helper::call('estimation.parceling', array('algorithm' => $algorithm, 'input' => $input, 'options' => $options));
	}
}

namespace cloudflow\csv
{
}

namespace cloudflow\csv
{
	function to_json($csv_file, $options)
	{
		return \cloudflow\api_helper::call('csv.to_json', array('csv_file' => $csv_file, 'options' => $options));
	}
}

namespace cloudflow\database_proxy
{
}

namespace cloudflow\database_proxy
{
	function count($proxy, $query, $options)
	{
		return \cloudflow\api_helper::call('database_proxy.count', array('proxy' => $proxy, 'query' => $query, 'options' => $options));
	}
}

namespace cloudflow\database_proxy
{
	function create($proxy, $data, $options)
	{
		return \cloudflow\api_helper::call('database_proxy.create', array('proxy' => $proxy, 'data' => $data, 'options' => $options));
	}
}

namespace cloudflow\database_proxy
{
	function delete($proxy, $id, $options)
	{
		return \cloudflow\api_helper::call('database_proxy.delete', array('proxy' => $proxy, 'id' => $id, 'options' => $options));
	}
}

namespace cloudflow\database_proxy
{
	function get($proxy, $id, $options)
	{
		return \cloudflow\api_helper::call('database_proxy.get', array('proxy' => $proxy, 'id' => $id, 'options' => $options));
	}
}

namespace cloudflow\database_proxy
{
	function get_all_proxies()
	{
		return \cloudflow\api_helper::call('database_proxy.get_all_proxies', array());
	}
}

namespace cloudflow\database_proxy
{
	function get_columns($proxy, $options)
	{
		return \cloudflow\api_helper::call('database_proxy.get_columns', array('proxy' => $proxy, 'options' => $options));
	}
}

namespace cloudflow\database_proxy
{
	function list_all($proxy, $query, $order_by, $fields, $options)
	{
		return \cloudflow\api_helper::call('database_proxy.list', array('proxy' => $proxy, 'query' => $query, 'order_by' => $order_by, 'fields' => $fields, 'options' => $options));
	}
}

namespace cloudflow\database_proxy
{
	function update($proxy, $data, $options)
	{
		return \cloudflow\api_helper::call('database_proxy.update', array('proxy' => $proxy, 'data' => $data, 'options' => $options));
	}
}

namespace cloudflow\database_proxy
{
	function poll_for_result($workable_id, $time_out)
	{
		return \cloudflow\api_helper::call('database_proxy.poll_for_result', array('workable_id' => $workable_id, 'time_out' => $time_out));
	}
}

namespace cloudflow\dataconnector
{
}

namespace cloudflow\dataconnector
{
	function custom_function($data_connector, $function, $parameters, $options)
	{
		return \cloudflow\api_helper::call('dataconnector.custom_function', array('data_connector' => $data_connector, 'function' => $function, 'parameters' => $parameters, 'options' => $options));
	}
}

namespace cloudflow\dataconnector
{
	function get($data_connector, $table, $record_id, $options)
	{
		return \cloudflow\api_helper::call('dataconnector.get', array('data_connector' => $data_connector, 'table' => $table, 'record_id' => $record_id, 'options' => $options));
	}
}

namespace cloudflow\dataconnector
{
	function get_all_table_names($data_connector, $options)
	{
		return \cloudflow\api_helper::call('dataconnector.get_all_table_names', array('data_connector' => $data_connector, 'options' => $options));
	}
}

namespace cloudflow\dataconnector
{
	function list_all($data_connector, $table, $query, $order_by, $fields, $options)
	{
		return \cloudflow\api_helper::call('dataconnector.list', array('data_connector' => $data_connector, 'table' => $table, 'query' => $query, 'order_by' => $order_by, 'fields' => $fields, 'options' => $options));
	}
}

namespace cloudflow\dataconnector
{
	function list_hql($data_connector, $table, $hql_query, $order_by, $fields, $options)
	{
		return \cloudflow\api_helper::call('dataconnector.list_hql', array('data_connector' => $data_connector, 'table' => $table, 'hql_query' => $hql_query, 'order_by' => $order_by, 'fields' => $fields, 'options' => $options));
	}
}

namespace cloudflow\dataconnector
{
	function update($data_connector, $table, $record_data, $options)
	{
		return \cloudflow\api_helper::call('dataconnector.update', array('data_connector' => $data_connector, 'table' => $table, 'record_data' => $record_data, 'options' => $options));
	}
}

namespace cloudflow\xls
{
}

namespace cloudflow\xls
{
	function get_cell($file, $sheet, $cellname)
	{
		return \cloudflow\api_helper::call('xls.get_cell', array('file' => $file, 'sheet' => $sheet, 'cellname' => $cellname));
	}
}

namespace cloudflow\xls
{
	function to_json($excel_data, $options)
	{
		return \cloudflow\api_helper::call('xls.to_json', array('excel_data' => $excel_data, 'options' => $options));
	}
}

namespace cloudflow\xml
{
}

namespace cloudflow\xml
{
	function transform($xml_data, $transformation_url, $options)
	{
		return \cloudflow\api_helper::call('xml.transform', array('xml_data' => $xml_data, 'transformation_url' => $transformation_url, 'options' => $options));
	}
}

namespace cloudflow\xml
{
	function update($xml_data, $updates, $options)
	{
		return \cloudflow\api_helper::call('xml.update', array('xml_data' => $xml_data, 'updates' => $updates, 'options' => $options));
	}
}

namespace cloudflow\xml
{
	function xml_to_json($xml_data, $xml_template, $strip_whitespace)
	{
		return \cloudflow\api_helper::call('xml.xml_to_json', array('xml_data' => $xml_data, 'xml_template' => $xml_template, 'strip_whitespace' => $strip_whitespace));
	}
}

namespace cloudflow\len
{
}

namespace cloudflow\len
{
	function to_tiff($len, $tiff, $options)
	{
		return \cloudflow\api_helper::call('len.to_tiff', array('len' => $len, 'tiff' => $tiff, 'options' => $options));
	}
}

namespace cloudflow\tiff
{
}

namespace cloudflow\tiff
{
	function to_pdf($tiff, $pdf, $options)
	{
		return \cloudflow\api_helper::call('tiff.to_pdf', array('tiff' => $tiff, 'pdf' => $pdf, 'options' => $options));
	}
}

namespace cloudflow\hell_gravure
{
}

namespace cloudflow\hell_gravure
{
	function create_heliodisk_jobticket($files, $pro, $options)
	{
		return \cloudflow\api_helper::call('hell_gravure.create_heliodisk_jobticket', array('files' => $files, 'pro' => $pro, 'options' => $options));
	}
}

namespace cloudflow\share
{
}

namespace cloudflow\share
{
	function get_status()
	{
		return \cloudflow\api_helper::call('share.get_status', array());
	}
}

namespace cloudflow\site
{
}

namespace cloudflow\site
{
	function add($url, $admin_name, $admin_password)
	{
		return \cloudflow\api_helper::call('site.add', array('url' => $url, 'admin_name' => $admin_name, 'admin_password' => $admin_password));
	}
}

namespace cloudflow\site
{
	function cancel_sync($cloudflow_url, $signature, $sender_site)
	{
		return \cloudflow\api_helper::call('site.cancel_sync', array('cloudflow_url' => $cloudflow_url, 'signature' => $signature, 'sender_site' => $sender_site));
	}
}

namespace cloudflow\site
{
	function check_deleted_files($urls)
	{
		return \cloudflow\api_helper::call('site.check_deleted_files', array('urls' => $urls));
	}
}

namespace cloudflow\site
{
	function check_files($files, $time, $share_version, $update_asset, $signature, $sender_site)
	{
		return \cloudflow\api_helper::call('site.check_files', array('files' => $files, 'time' => $time, 'share_version' => $share_version, 'update_asset' => $update_asset, 'signature' => $signature, 'sender_site' => $sender_site));
	}
}

namespace cloudflow\site
{
	function execute($site, $method_name, $parameters, $options)
	{
		return \cloudflow\api_helper::call('site.execute', array('site' => $site, 'method_name' => $method_name, 'parameters' => $parameters, 'options' => $options));
	}
}

namespace cloudflow\site
{
	function finish_update_file($cloudflow_url, $source_url, $md5, $md5_ad, $data_type, $apple_double, $mod_time, $signature, $sender_site)
	{
		return \cloudflow\api_helper::call('site.finish_update_file', array('cloudflow_url' => $cloudflow_url, 'source_url' => $source_url, 'md5' => $md5, 'md5_ad' => $md5_ad, 'data_type' => $data_type, 'apple_double' => $apple_double, 'mod_time' => $mod_time, 'signature' => $signature, 'sender_site' => $sender_site));
	}
}

namespace cloudflow\site
{
	function init_sync($cloudflow_url, $md5, $md5_ad, $file_size, $block_size, $data_type, $signature, $sender_site)
	{
		return \cloudflow\api_helper::call('site.init_sync', array('cloudflow_url' => $cloudflow_url, 'md5' => $md5, 'md5_ad' => $md5_ad, 'file_size' => $file_size, 'block_size' => $block_size, 'data_type' => $data_type, 'signature' => $signature, 'sender_site' => $sender_site));
	}
}

namespace cloudflow\site
{
	function get_changes($sync_spec_name, $mapping_id, $time, $last_check, $sender_site, $share_version, $sprint_major, $sprint_minor, $sprint_update, $signature)
	{
		return \cloudflow\api_helper::call('site.get_changes', array('sync_spec_name' => $sync_spec_name, 'mapping_id' => $mapping_id, 'time' => $time, 'last_check' => $last_check, 'sender_site' => $sender_site, 'share_version' => $share_version, 'sprint_major' => $sprint_major, 'sprint_minor' => $sprint_minor, 'sprint_update' => $sprint_update, 'signature' => $signature));
	}
}

namespace cloudflow\site
{
	function get_changed_mappings($last_check, $sender_site)
	{
		return \cloudflow\api_helper::call('site.get_changed_mappings', array('last_check' => $last_check, 'sender_site' => $sender_site));
	}
}

namespace cloudflow\site
{
	function list_all()
	{
		return \cloudflow\api_helper::call('site.list', array());
	}
}

namespace cloudflow\site
{
	function list_files($sync_spec_name, $mapping_id, $time, $share_version, $signature, $sender_site)
	{
		return \cloudflow\api_helper::call('site.list_files', array('sync_spec_name' => $sync_spec_name, 'mapping_id' => $mapping_id, 'time' => $time, 'share_version' => $share_version, 'signature' => $signature, 'sender_site' => $sender_site));
	}
}

namespace cloudflow\site
{
	function prepare_update_file($cloudflow_url, $data_size, $reuse_blocks, $signature, $sender_site)
	{
		return \cloudflow\api_helper::call('site.prepare_update_file', array('cloudflow_url' => $cloudflow_url, 'data_size' => $data_size, 'reuse_blocks' => $reuse_blocks, 'signature' => $signature, 'sender_site' => $sender_site));
	}
}

namespace cloudflow\site
{
	function register($sites, $signature, $sender_site)
	{
		return \cloudflow\api_helper::call('site.register', array('sites' => $sites, 'signature' => $signature, 'sender_site' => $sender_site));
	}
}

namespace cloudflow\site
{
	function remove_file_or_folder($url)
	{
		return \cloudflow\api_helper::call('site.remove_file_or_folder', array('url' => $url));
	}
}

namespace cloudflow\site
{
	function request_session($site, $user_name, $options)
	{
		return \cloudflow\api_helper::call('site.request_session', array('site' => $site, 'user_name' => $user_name, 'options' => $options));
	}
}

namespace cloudflow\site
{
	function sync_file($source_site, $source_url, $target_site, $target_url)
	{
		return \cloudflow\api_helper::call('site.sync_file', array('source_site' => $source_site, 'source_url' => $source_url, 'target_site' => $target_site, 'target_url' => $target_url));
	}
}

namespace cloudflow\site
{
	function sync_folder($source_site, $source_url, $target_site, $target_url, $options)
	{
		return \cloudflow\api_helper::call('site.sync_folder', array('source_site' => $source_site, 'source_url' => $source_url, 'target_site' => $target_site, 'target_url' => $target_url, 'options' => $options));
	}
}

namespace cloudflow\site
{
	function setup($site)
	{
		return \cloudflow\api_helper::call('site.setup', array('site' => $site));
	}
}

namespace cloudflow\site
{
	function unlink($site_name)
	{
		return \cloudflow\api_helper::call('site.unlink', array('site_name' => $site_name));
	}
}

namespace cloudflow\site
{
	function watch_file($syncspec, $mapping_id, $cloudflow_url)
	{
		return \cloudflow\api_helper::call('site.watch_file', array('syncspec' => $syncspec, 'mapping_id' => $mapping_id, 'cloudflow_url' => $cloudflow_url));
	}
}

namespace cloudflow\syncspec
{
}

namespace cloudflow\syncspec
{
	function clean_up_after_removal($spec, $mapping)
	{
		return \cloudflow\api_helper::call('syncspec.clean_up_after_removal', array('spec' => $spec, 'mapping' => $mapping));
	}
}

namespace cloudflow\syncspec
{
	function create($data)
	{
		return \cloudflow\api_helper::call('syncspec.create', array('data' => $data));
	}
}

namespace cloudflow\syncspec
{
	function list_all($query, $fields)
	{
		return \cloudflow\api_helper::call('syncspec.list', array('query' => $query, 'fields' => $fields));
	}
}

namespace cloudflow\syncspec
{
	function list_with_options($query, $order_by, $fields, $options)
	{
		return \cloudflow\api_helper::call('syncspec.list_with_options', array('query' => $query, 'order_by' => $order_by, 'fields' => $fields, 'options' => $options));
	}
}

namespace cloudflow\syncspec
{
	function get($id)
	{
		return \cloudflow\api_helper::call('syncspec.get', array('id' => $id));
	}
}

namespace cloudflow\syncspec
{
	function delete($spec)
	{
		return \cloudflow\api_helper::call('syncspec.delete', array('spec' => $spec));
	}
}

namespace cloudflow\syncspec
{
	function add_mapping($spec, $mapping)
	{
		return \cloudflow\api_helper::call('syncspec.add_mapping', array('spec' => $spec, 'mapping' => $mapping));
	}
}

namespace cloudflow\syncspec
{
	function remove_mapping($spec, $mapping)
	{
		return \cloudflow\api_helper::call('syncspec.remove_mapping', array('spec' => $spec, 'mapping' => $mapping));
	}
}

namespace cloudflow\syncspec
{
	function remove_file_mapping($spec, $source_site, $source_url)
	{
		return \cloudflow\api_helper::call('syncspec.remove_file_mapping', array('spec' => $spec, 'source_site' => $source_site, 'source_url' => $source_url));
	}
}

namespace cloudflow\syncspec
{
	function update($data)
	{
		return \cloudflow\api_helper::call('syncspec.update', array('data' => $data));
	}
}

namespace cloudflow\syncspec
{
	function update_mapping($spec, $name, $changes)
	{
		return \cloudflow\api_helper::call('syncspec.update_mapping', array('spec' => $spec, 'name' => $name, 'changes' => $changes));
	}
}

namespace cloudflow\xliff
{
}

namespace cloudflow\xliff
{
	function from_json($json_data, $xliff_url, $options)
	{
		return \cloudflow\api_helper::call('xliff.from_json', array('json_data' => $json_data, 'xliff_url' => $xliff_url, 'options' => $options));
	}
}

namespace cloudflow\xliff
{
	function to_json($xml_data, $options)
	{
		return \cloudflow\api_helper::call('xliff.to_json', array('xml_data' => $xml_data, 'options' => $options));
	}
}

namespace cloudflow\webtrace
{
}

namespace cloudflow\webtrace
{
	function list_all($query, $fields)
	{
		return \cloudflow\api_helper::call('webtrace.list', array('query' => $query, 'fields' => $fields));
	}
}

namespace cloudflow\webtrace
{
	function list_with_options($query, $order_by, $fields, $options)
	{
		return \cloudflow\api_helper::call('webtrace.list_with_options', array('query' => $query, 'order_by' => $order_by, 'fields' => $fields, 'options' => $options));
	}
}

namespace cloudflow\registration
{
}

namespace cloudflow\registration
{
	function create($data)
	{
		return \cloudflow\api_helper::call('registration.create', array('data' => $data));
	}
}

namespace cloudflow\registration
{
	function delete($id)
	{
		return \cloudflow\api_helper::call('registration.delete', array('id' => $id));
	}
}

namespace cloudflow\registration
{
	function delete_multiple($ids)
	{
		return \cloudflow\api_helper::call('registration.delete_multiple', array('ids' => $ids));
	}
}

namespace cloudflow\registration
{
	function delete_by_query($query, $options)
	{
		return \cloudflow\api_helper::call('registration.delete_by_query', array('query' => $query, 'options' => $options));
	}
}

namespace cloudflow\registration
{
	function get($id)
	{
		return \cloudflow\api_helper::call('registration.get', array('id' => $id));
	}
}

namespace cloudflow\registration
{
	function list_all($query, $fields)
	{
		return \cloudflow\api_helper::call('registration.list', array('query' => $query, 'fields' => $fields));
	}
}

namespace cloudflow\registration
{
	function list_with_options($query, $order_by, $fields, $options)
	{
		return \cloudflow\api_helper::call('registration.list_with_options', array('query' => $query, 'order_by' => $order_by, 'fields' => $fields, 'options' => $options));
	}
}

namespace cloudflow\registration
{
	function update($data)
	{
		return \cloudflow\api_helper::call('registration.update', array('data' => $data));
	}
}

namespace cloudflow\registration
{
	function send_email($_id)
	{
		return \cloudflow\api_helper::call('registration.send_email', array('_id' => $_id));
	}
}

