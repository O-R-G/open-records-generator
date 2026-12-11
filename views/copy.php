<?php
$browse_url = $admin_path."browse/".$uu->urls();
$l_url = $admin_path."copy";
if($uu->urls())
{
	$l_url .= "/".$uu->urls();
}
?><div id="body-container">
	<div id="body"><?php
	// $all_items = $oo->traverse(0);
	// for($i = 0; $i < 10; $i++)
	// {
	// 	echo implode(' > ', $all_items[$i]) . '<br>';
	// }
	// $all_items_recursive = $oo->traverse_recursive(0);
	// for($i = 0; $i < 10; $i++)
	// {
	// 	echo implode(' > ', $all_items_recursive[$i]) . '<br>';
	// }
	// die();
	// TODO: this code is duplicated in 
	// + add.php 
	// + browse.php
	// + edit.php
	// + link.php
	// ancestors
	$a_url = $admin_path."browse";
	for($i = 0; $i < count($uu->ids)-1; $i++)
	{
		$a = $uu->ids[$i];
		$ancestor = $oo->get($a);
		$a_url.= "/".$ancestor["url"];
		?><div class="ancestor">
			<a href="<?php echo $a_url . $q; ?>"><?php echo $ancestor["name1"]; ?></a>
		</div><?php
	}
	// END TODO
	
	// this code is duplicated in:
	// + link.php
	// + add.php
	if($uu->id)
	{
	?><div class="self-container">
		<?php 
			require_once(__DIR__ . '/includes/self.php');
			echo renderSelf($name, $browse_url, $uu->id);
		?>
	</div><?
	}
	if($rr->action != "copy") 
	{
		?><div id="form-container">
			<div>
				<p>You are copying an existing object.</p>
				<p>The copied object will remain in its original location and also appear here.</p> 
				<p>Please choose from the list of active objects:</p>
			</div>
			<form 
				enctype="multipart/form-data"
				action="<? echo $l_url; ?>"
				method="post"
				onsubmit="checkFamilyRole(event);"
			>
				<div class="form">
					<div class="select-container">
						<select name='wires_toid' data-reference="<? echo $uu->id; ?>" data-search-url="<? echo $admin_path; ?>ajax/search-objects.php" data-display-id="<? echo $display_id ? '1' : ''; ?>">
							<option value="" disabled selected>Type to search&hellip;</option>
						</select>
						<div class = 'filter-container'>
							<input class = 'filter_input' type = '' placeholder = 'Filter by keywords'><a href = '#null' class = 'filter_btn'>FILTER...</a><a href = '#null' class = 'clear_btn'>CLEAR...</a>
						</div>
					</div>
					<div class="button-container">
						<div>
							<input 
								id="isDeep"
								name='isDeep' 
								type='checkbox' 
								value="true"
								checked
							>
							<label for="isDeep">Copy children</label>
						</div>
						<br>
						<input 
							name='action' 
							type='hidden' 
							value='copy'
						>
						<input 
							name='cancel' 
							type='button' 
							value='Cancel' 
							onClick="<? echo $js_back; ?>"
						>
						<button>Copy Object</button>
						
					</div>
				</div>
			</form>
		</div>
		<script>
			/* 
			    filter 
			*/
			let filter_btn = document.getElementsByClassName('filter_btn')[0];
			let filter_input = document.getElementsByClassName('filter_input')[0];
			let clear_input = document.getElementsByClassName('clear_btn')[0];
			let select = document.querySelector('.select-container > select');
			let placeholder_html = select.innerHTML;
			let search_url = select.dataset.searchUrl;
			let reference = select.dataset.reference;
			let display_id = !!select.dataset.displayId;

			let search_offset = 0;
			const LOAD_MORE = '__load_more__';
			const PAGE_SIZE = 50; // rows per page; sent to search-objects.php as &limit=

			function buildOption(item){
				let opt = document.createElement('option');
				opt.value = item.id;
				opt.dataset.familyRole = item.role;
				opt.textContent = item.indent + (display_id ? '[' + item.id + '] ' : '') + item.name;
				return opt;
			}

			function appendLoadMore(){
				let opt = document.createElement('option');
				opt.value = LOAD_MORE;
				opt.textContent = 'Load more…';
				select.appendChild(opt);
			}

			function removeLoadMore(){
				let existing = select.querySelector('option[value="' + LOAD_MORE + '"]');
				if(existing)
					select.removeChild(existing);
			}

			function renderOptions(items){
				select.innerHTML = '';
				search_offset = 0;
				if(!items.length){
					let opt = document.createElement('option');
					opt.disabled = true;
					opt.selected = true;
					opt.textContent = 'No results found';
					select.appendChild(opt);
					return;
				}
				for(let item of items)
					select.appendChild(buildOption(item));
				select.options[0].selected = true;
				if(items.length === PAGE_SIZE){
					search_offset = PAGE_SIZE;
					appendLoadMore();
				}
			}

			function loadMore(){
				let term = filter_input.value.trim();
				let url = search_url + '?term=' + encodeURIComponent(term) + '&reference=' + encodeURIComponent(reference) + '&offset=' + search_offset + '&limit=' + PAGE_SIZE;
				fetch(url)
					.then(res => res.json())
					.then(items => {
						removeLoadMore();
						for(let item of items)
							select.appendChild(buildOption(item));
						if(items.length === PAGE_SIZE){
							search_offset += PAGE_SIZE;
							appendLoadMore();
						}
					})
					.catch(() => alert('Search failed, please try again.'));
			}

			select.addEventListener('change', function(){
				if(select.value === LOAD_MORE)
					loadMore();
			});

			function search(){
				let term = filter_input.value.trim();
				if(!term){
					select.innerHTML = placeholder_html;
					return;
				}
				let url = search_url + '?term=' + encodeURIComponent(term) + '&reference=' + encodeURIComponent(reference) + '&limit=' + PAGE_SIZE;
				fetch(url)
					.then(res => res.json())
					.then(renderOptions)
					.catch(() => alert('Search failed, please try again.'));
			}

			filter_btn.addEventListener('click', search);
			filter_input.addEventListener('keydown', function(e){
				if(e.key === 'Enter'){
					e.preventDefault();
					search();
				}
			});
			clear_input.addEventListener('click', function(){
				filter_input.value = '';
				select.innerHTML = placeholder_html;
			});

			// isDeepInput.onchange = ()=>{
			// 	console.log('onchange');
			// 	let options_with_role = document.querySelectorAll('option:not([data-family-role=""])');
			// 	console.log(options_with_role);
			// 	if (isDeepInput.checked) {
			// 		for(let opt of options_with_role) {
			// 			opt.disabled = true;
			// 			console.log(opt);
			// 		}
			// 	}
			// 	else {
			// 		for(let opt of options_with_role) {
			// 			opt.disabled = false;
			// 		}
			// 	}
			// }

			function checkFamilyRole(event){
				event.preventDefault();
				
				let form = event.target;
				let select = form.querySelector('select');
				let selected = select.options[select.selectedIndex];
				let role = selected.getAttribute('data-family-role');
				if(role && role !== 'child') {
					console.log(selected.getAttribute('data-family-role'));
					if(isDeepInput = form.querySelector('input[name="isDeep"]')) { 
						// console.log(isDeepInput.value);
						if(isDeepInput.checked) {
							alert('You can\'t copy this record when "Copy children" is checked');
							return;
						}
					}
				}
				
				form.submit();
			}
		</script>
	<? 
	}
	else 
	{
		// create / reactivate wire 
		// TODO:
		// + look for an inactive wire with the same fromid and toid?
		//   to avoid re-creating wires that are just inactive?
		//   is this worth the computation?
		function copyRecord($toid, $fromid, $isDeep = false, $isUnique = false){
			global $vars;
			global $db;
			global $media_root;
			global $ww;
			global $oo;

			$vars_string = implode('`, `', $vars);
			$vars_string = '`' . $vars_string . '`';
			$vars_string .= ', `created`, `modified`';
			// duplicate object record
			$sql = "INSERT INTO objects (".$vars_string.") SELECT ".$vars_string." FROM objects WHERE id = '".$toid."'";
			$res = $db->query($sql);
			$insert_id = $db->insert_id;

			/* 
			   add '. * (copy)' to name1
               add '-copy' to url
			*/
			if(!$isUnique)
			{
				$sql = "SELECT name1, url FROM objects WHERE id = '$toid' AND active = 1";
				$res = $db->query($sql);
				$row = $res->fetch_assoc();
				$name1 = "." . $row['name1'] . " (copy)";
				$url = $row['url'] . "-(copy)";
				$sql = "UPDATE objects SET name1 = '" . $name1 . "', url = '" . $url . "' WHERE id = " . $insert_id . "";
				$res = $db->query($sql);
			}
            
			/* 
			  duplicate media
			  get media file attached to object being copied
			*/
			$sql = "SELECT * from media where object = '$toid' AND active = '1'";
			$res = $db->query($sql);
			$m_arr_arr = array();
			while($row = $res->fetch_assoc())
			{
				$m_arr = array();
				$m_file = m_root($row);
				
				$sql = "SELECT id FROM media ORDER BY id DESC LIMIT 1";
				$res_n = $db->query($sql);
				$n = $res_n->fetch_assoc()["id"] + 1;
				
				$m_file_copy = $media_root.m_pad($n).".".$row['type'];
				copy($m_file, $m_file_copy);
				
				$sql = "INSERT INTO media (type, caption, object, created, modified)
				SELECT type, caption, '$insert_id', created, modified
				FROM media
				WHERE id = '".$row['id']."'";
				$db->query($sql);
			}
			$ww->create_wire($fromid, $insert_id);
			if($isDeep) {
				$children = $oo->children($toid);
				foreach($children as $child){
					$copied_id = copyRecord($child['id'], $insert_id, $isDeep, true);
					// $descendant = $oo->children($child['id']);
					// if( count($descendant) ) loopChildren($child['id'], $descendant);
				}
				// loopChildren($uu->id, $children);
			}

			return $insert_id;
		}

		// function loopChildren($id, $children){
		// 	global $oo;
		// 	foreach($children as $child){
		// 		$copied = copyRecord($child['id'], $id, true);
		// 		$descendant = $oo->children($child['id']);
		// 		if( count($descendant) ) loopChildren($child['id'], $descendant);
		// 	}
		// }

		if($rr->wires_toid)
		{
			$wires_toid = addslashes($rr->wires_toid);
			$copied_id = copyRecord($wires_toid, $uu->id, $rr->isDeep);
			
		?><div>Record copied successfully.</div><?
		}
		else
		{
		?><div>Record not copied, please <a href="<? echo $js_back; ?>">try again</a>.</div><?
		}
	}
	?></div>
</div>
