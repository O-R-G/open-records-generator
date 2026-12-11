<?php
/*
	ajax endpoint used by views/copy.php and views/link.php
	to populate their object picker <select> on demand,
	instead of rendering the entire tree (thousands of <option>s)
	up front on every page load.

	GET params:
	  term      - search text, matched against objects.name1
	  reference - id of the object currently being linked/copied,
	              used to tag each result's role (self/ancestor/child)
	  offset    - how many matching rows to skip (pagination)
	  limit     - max rows to return per page; defaults to 50 if
	              not given or not numeric (callers should keep this
	              in sync with their own PAGE_SIZE constant)

	returns: JSON array of { id, name, indent, role }, capped at limit rows;
	a full result (length === limit) means there may be more at the next offset
*/

header('Content-Type: application/json');

$config_dir = __DIR__ . "/../config/";
require_once($config_dir."config.php");

$user = $_SERVER['PHP_AUTH_USER'] ? $_SERVER['PHP_AUTH_USER'] : $_SERVER['REDIRECT_REMOTE_USER'];
if($user == 'dev')
	$user = 'admin';
$db = db_connect($user);

$oo = new Objects();

$term = isset($_GET['term']) ? trim($_GET['term']) : '';
$demo_full_list = isset($_GET['demo-full-list']);
$offset = isset($_GET['offset']) ? trim($_GET['offset']) : 0;
$limit = isset($_GET['limit']) && is_numeric($_GET['limit']) ? (int)$_GET['limit'] : 50;
$reference = isset($_GET['reference']) && is_numeric($_GET['reference']) ? (int)$_GET['reference'] : 0;

$results = array();

if($term !== '')
{
	$items = $oo->traverse_recursive(0, $reference, array(), $term, $limit, $offset);
	foreach($items as $i)
	{
		$results[] = array(
			'id' => (int)$i['toid'],
			'name' => $i['name1'],
			'indent' => html_entity_decode($i['indent']),
			'role' => $i['role']
		);
	}
} else if($demo_full_list) {
	$items = $oo->traverse_recursive(0, $reference, array(), $term, $limit, $offset);
	foreach($items as $key => $i)
	{
		$datetime = $key === 0 ? date('Y-m-d H:i:s') : '';
		$results[] = array(
			'id' => (int)$i['toid'],
			'name' => $i['name1'],
			'indent' => html_entity_decode($i['indent']),
			'role' => $i['role'],
			'time' => $datetime
		);
	}
}

echo json_encode($results);
$db->close();
