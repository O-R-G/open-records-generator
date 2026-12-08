<?php

$browse_url = $admin_path.'browse/'.$uu->urls();

$urlIsValid = true;
// for use on add.php
// return false if process fails
// (siblings must not have same url slug as object)
// return id of new object on success
function insert_object(&$new, $siblings)
{
	global $oo;
	global $urlIsValid;

	// set default name if no name given
	if(!$new['name1'])
		$new['name1'] = 'untitled';

	// slug-ify url
	if($new['url'])
		$new['url'] = slug($new['url']);

	if(empty($new['url']))
		$new['url'] = slug($new['name1']);

	// make sure url doesn't clash with urls of siblings
	$s_urls = array();
	foreach($siblings as $s_id)
		$s_urls[] = $oo->get($s_id)['url'];

	// deal with dates
	if(!empty($new['begin']))
	{
		$dt = strtotime($new['begin']);
		$new['begin'] = date($oo::MYSQL_DATE_FMT, $dt);
	}

	if(!empty($new['end']))
	{
		$dt = strtotime($new['end']);
		$new['end'] = date($oo::MYSQL_DATE_FMT, $dt);
	}

	// make mysql happy with nulls and such
	foreach($new as $key => $value)
	{
		if($value)
			$new[$key] = "'".$value."'";
		else
			$new[$key] = "null";
	}

	$id = $oo->insert($new);

	// need to strip out the quotes that were added to appease sql
	$u = str_replace("'", "", $new['url']);
	$urlIsValid = validate_url($u, $s_urls);
	if( !$urlIsValid )
	{
		$url = valid_url($u, strval($id), $s_urls);
		$new['url'] = "'".$url."'";
		$oo->update($id, $new);
	}

	return $id;
}

?><div id="body-container">
	<div id="body" class="centre"><?
	// TODO: this code is duplicated in
	// + add.php
	// + browse.php
	// + edit.php
	// + link.php
	// ancestors
	require_once(__DIR__ . '/includes/ancestors.php');
	echo renderAncestors($uu->ids);
	// END TODO

		// this code is duplicated in:
		// + link.php
		// + add.php
		?><div class="self-container">
			<?php 
				require_once(__DIR__ . '/includes/self.php');
				echo renderSelf($name, $browse_url, $uu->id);
			?>
		</div><?


		// show form
		if($rr->action != "add")
		{
			$form_url = $admin_path."add";
			if($uu->urls())
				$form_url.="/".$uu->urls();
			$form_url .= $q;
		?><div id="form-container">
			<div class="self">You are adding a new object.</div>
			<form
				enctype="multipart/form-data"
				action="<? echo $form_url; ?>"
				method="post"
			>
				<div class="form"><?
				// object data
				foreach($vars as $var)
				{
					?><div class="field">
						<div class="field-name"><? echo $var_info["label"][$var]; ?></div>
						<div><?
						if($var_info["input-type"][$var] == "textarea")
						{
						?><textarea name='<? echo $var; ?>' class='large'></textarea><?
						}
						else
						{
						?><input
							name='<? echo $var; ?>'
							type='<? echo $var_info["input-type"][$var]; ?>'
						><?
						}
						?></div>
					</div><?
				}
				//  upload new images
				for ($j = 0; $j < $settings["max_uploads"]; $j++)
				{
					?><div class="field">
						<span class="field-name">Image <? echo $j+1; ?></span>
						<span>
							<input type='file' name='uploads[]'>
							<!-- textarea name="captions[]" class="caption"></textarea -->
						</span>
					</div><?
				}
				?></div>
				<div class="button-container">
					<input
						type='hidden'
						name='action'
						value='add'
					>
					<input
						type='button'
						name='cancel'
						value='Cancel'
						onClick="<? echo $js_back; ?>"
					>
					<input
						type='submit'
						name='submit'
						value='Add Object'
					>
				</div>
			</form>
		</div><?
		}
		// process form
		else
		{
			// rank belongs to the wire linking the new object to this
			// parent, not to the object itself
			$object_vars = array_values(array_diff($vars, array("rank")));
			$f = array();
			// objects
			foreach($object_vars as $var)
				$f[$var] = addslashes($rr->$var);
			$siblings = $oo->children_ids($uu->id);
			$toid = insert_object($f, $siblings);
			if($toid)
			{
				// wires
				$ww->create_wire($uu->id, $toid, $rr->rank);
				// media
				process_media($toid);
				if(isset($post_processing_script_paths) && is_array($post_processing_script_paths)) {
					foreach($post_processing_script_paths as $script_path) {
						if(file_exists($script_path)) {
							include_once($script_path);
						}
					}
				}
			?><div>Record added successfully.
				<?
				if(!$urlIsValid)
				{
				?><br><br>*** The url of this record is set to <?= $f['url']; ?> because of a conflict with another record. ***<?
				}
				?>
			</div><?
			}
			else
			{
			?><div>Record not created, please <a href="<? echo $js_back; ?>">try again.</a></div><?
			}
		}
	?></div>
</div>
