<?php
require_once(__DIR__ . '/config.php');
require_once(__DIR__ . '/security.php');
require_once(__DIR__ . '/captcha.php');
// Database Connection Initialization with Secure Exception Handling
mysqli_report(MYSQLI_REPORT_OFF);
$con = @mysqli_connect($host_name, $db_user, $db_password, $db_name);
if (!$con) {
    error_log("Database connection failed for user '{$db_user}': " . mysqli_connect_error());
    if (!defined('REST_API') && (!isset($_SERVER['HTTP_ACCEPT']) || strpos($_SERVER['HTTP_ACCEPT'], 'application/json') === false)) {
        http_response_code(503);
        die("<!DOCTYPE html><html lang='en'><head><meta charset='utf-8'><title>Database Setup Required - Online Law</title><meta name='viewport' content='width=device-width, initial-scale=1'><style>body{font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;background:#0f172a;color:#f8fafc;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:20px;box-sizing:border-box;}.card{background:#1e293b;border:1px solid #334155;border-radius:16px;max-width:560px;width:100%;padding:36px;box-shadow:0 20px 25px -5px rgba(0,0,0,0.5);}h2{color:#f87171;margin-top:0;font-size:22px;}p{color:#94a3b8;font-size:14.5px;line-height:1.6;}code{background:#0f172a;color:#38bdf8;padding:2px 6px;border-radius:4px;font-size:13px;}.highlight{background:#0f172a;border-left:3px solid #f59e0b;padding:12px 16px;border-radius:0 8px 8px 0;margin:20px 0;font-size:13.5px;color:#e2e8f0;}</style></head><body><div class='card'><h2>Database Connection Error</h2><p>The application could not connect to MySQL database <code>" . htmlspecialchars($db_name) . "</code> with user <code>" . htmlspecialchars($db_user) . "</code>.</p><div class='highlight'><strong>How to fix:</strong><br>Check your server's <code>.env</code> file in the website root directory and ensure <code>DB_USER</code> and <code>DB_PASS</code> match your Hostinger MySQL database credentials.</div><p style='margin-bottom:0;font-size:13px;'>If you just uploaded files from your local Laragon/XAMPP environment, remember that your production database password is required on the server.</p></div></body></html>");
    }
} else {
    mysqli_set_charset($con, 'utf8mb4');
}
/*-------------- DUMMY DATA------------------------*/
//$user_id =1;

/*---------OfferPlant Master Functions-------------*/

function encode($input) {
 return strtr(base64_encode($input), '+/=', '._-');
}

function decode($input) {
 $url = base64_decode(strtr($input, '._-', '+/=')); 
 $parts = parse_url($url);
 parse_str($url, $query);
 return $query;
 //return $url;
}

function rnd_str($length_of_string) 
{ 
  
    // String of all alphanumeric character 
    $str_result = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz'; 
  
    // Shufle the $str_result and returns substring 
    // of specified length 
    return strtoupper(substr(str_shuffle($str_result),0, $length_of_string)); 
} 
function xss_clean($data)
{
        // Fix &entity\n;
        $data = str_replace(array('&amp;','&lt;','&gt;'), array('&amp;amp;','&amp;lt;','&amp;gt;'), $data);
        $data = preg_replace('/(&#*\w+)[\x00-\x20]+;/u', '$1;', $data);
        $data = preg_replace('/(&#x*[0-9A-F]+);*/iu', '$1;', $data);
        $data = html_entity_decode($data, ENT_COMPAT, 'UTF-8');

        // Remove any attribute starting with "on" or xmlns
        $data = preg_replace('#(<[^>]+?[\x00-\x20"\'])(?:on|xmlns)[^>]*+>#iu', '$1>', $data);

        // Remove javascript: and vbscript: protocols
        $data = preg_replace('#([a-z]*)[\x00-\x20]*=[\x00-\x20]*([`\'"]*)[\x00-\x20]*j[\x00-\x20]*a[\x00-\x20]*v[\x00-\x20]*a[\x00-\x20]*s[\x00-\x20]*c[\x00-\x20]*r[\x00-\x20]*i[\x00-\x20]*p[\x00-\x20]*t[\x00-\x20]*:#iu', '$1=$2nojavascript...', $data);
        $data = preg_replace('#([a-z]*)[\x00-\x20]*=([\'"]*)[\x00-\x20]*v[\x00-\x20]*b[\x00-\x20]*s[\x00-\x20]*c[\x00-\x20]*r[\x00-\x20]*i[\x00-\x20]*p[\x00-\x20]*t[\x00-\x20]*:#iu', '$1=$2novbscript...', $data);
        $data = preg_replace('#([a-z]*)[\x00-\x20]*=([\'"]*)[\x00-\x20]*-moz-binding[\x00-\x20]*:#u', '$1=$2nomozbinding...', $data);

        // Only works in IE: <span style="width: expression(alert('Ping!'));"></span>
        $data = preg_replace('#(<[^>]+?)style[\x00-\x20]*=[\x00-\x20]*[`\'"]*.*?expression[\x00-\x20]*\([^>]*+>#i', '$1>', $data);
        $data = preg_replace('#(<[^>]+?)style[\x00-\x20]*=[\x00-\x20]*[`\'"]*.*?behaviour[\x00-\x20]*\([^>]*+>#i', '$1>', $data);
        $data = preg_replace('#(<[^>]+?)style[\x00-\x20]*=[\x00-\x20]*[`\'"]*.*?s[\x00-\x20]*c[\x00-\x20]*r[\x00-\x20]*i[\x00-\x20]*p[\x00-\x20]*t[\x00-\x20]*:*[^>]*+>#iu', '$1>', $data);

        // Remove namespaced elements (we do not need them)
        $data = preg_replace('#</*\w+:\w[^>]*+>#i', '', $data);

        do
        {
                // Remove really unwanted tags
                $old_data = $data;
                $data = preg_replace('#</*(?:applet|b(?:ase|gsound|link)|embed|frame(?:set)?|i(?:frame|layer)|l(?:ayer|ink)|meta|object|s(?:cript|tyle)|title|xml)[^>]*+>#i', '', $data);
        }
        while ($old_data !== $data);

        // we are done...
        return $data;
}

function post_clean($arr_data)
{
	if(is_array($arr_data))
	{
		foreach( $arr_data as $data)
		{
			
		$key = array_search ($data, $arr_data);
			if(is_array($data))
			{
				post_clean($data);
			}
			else{
			$arr_data[$key] =xss_clean($data);
			}
		}
	}
	else{
		xss_clean($arr_data);
	}
	return $arr_data;
}

function verify_request()
    {
        $ref = parse_url($_SERVER["HTTP_REFERER"]);
        $rh  = $ref['host'];
        $mh = $_SERVER['HTTP_HOST'];
        
        if($rh <> $mh)
        {
            return false;
        }
		else{
			return true;
		}
    }

/**
 * Validate active administrator session against the op_user table using the stored token.
 *
 * @param bool $redirect Whether to automatically redirect or return false on invalid token
 * @return array|false Returns user array on success, false on failure
 */
function check_admin_auth($redirect = true) {
    global $con;

    if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
        session_start();
    }

    if (empty($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true || empty($_SESSION['admin_token']) || empty($_SESSION['user_id'])) {
        if ($redirect) {
            $is_ajax = isset($_REQUEST['ajax_action']) || 
                       (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || 
                       (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false);
            if ($is_ajax) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['status' => 'error', 'message' => 'Unauthorized access. Please log in.']);
                exit();
            }
            header("Location: login.php");
            exit();
        }
        return false;
    }

    $auth_uid = intval($_SESSION['user_id']);
    $auth_token = mysqli_real_escape_string($con, $_SESSION['admin_token']);
    $auth_check = direct_sql("SELECT id, user_name, full_name, user_type, status, token FROM op_user WHERE id = $auth_uid AND token = '$auth_token' LIMIT 1");

    if (empty($auth_check['count']) || $auth_check['count'] == 0) {
        unset($_SESSION['admin_logged_in'], $_SESSION['admin_token'], $_SESSION['user_id'], $_SESSION['username'], $_SESSION['full_name'], $_SESSION['user_type']);
        if ($redirect) {
            $_SESSION = [];
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_destroy();
            }
            $is_ajax = isset($_REQUEST['ajax_action']) || 
                       (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || 
                       (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false);
            if ($is_ajax) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['status' => 'error', 'message' => 'Session expired or invalidated. Please sign in again.']);
                exit();
            }
            header("Location: login.php?msg=session_invalid");
            exit();
        }
        return false;
    }

    $auth_user = $auth_check['data'][0];
    if (!empty($auth_user['status']) && strtoupper($auth_user['status']) === 'BLOCK') {
        unset($_SESSION['admin_logged_in'], $_SESSION['admin_token'], $_SESSION['user_id'], $_SESSION['username'], $_SESSION['full_name'], $_SESSION['user_type']);
        if ($redirect) {
            $_SESSION = [];
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_destroy();
            }
            header("Location: login.php?msg=account_blocked");
            exit();
        }
        return false;
    }

    // Keep session data synchronized with database
    $_SESSION['username'] = $auth_user['user_name'];
    $_SESSION['full_name'] = $auth_user['full_name'] ?: $auth_user['user_name'];
    $_SESSION['user_type'] = $auth_user['user_type'] ?: 'ADMIN';

    return $auth_user;
}

function csv_import($table, $pkey='id') // Import CSV FILE to Table
	{
		if (!empty($_FILES['file']['name'])) {
			$val = validate_uploaded_file($_FILES['file'], ['csv']);
			if (!$val['safe']) {
				return ['status' => 'error', 'msg' => $val['error']];
			}
			$change = $new = 0;
			if (is_uploaded_file($_FILES['file']['tmp_name'])) {
						
				// Open uploaded CSV file with read-only mode
				$csvFile = fopen($_FILES['file']['tmp_name'], 'r');
				$col_list= array_map('trim',fgetcsv($csvFile));
				print_r($col_list);
				while(($line = fgetcsv($csvFile)) !== FALSE){
					$all_data = array_combine($col_list,$line);
					//$search[$pkey] =trim($all_data[$pkey]);
					//$search_result = get_all($table,'*', $search, $pkey);
					$search_result = get_data($table,$all_data[$pkey],null,$pkey);
						echo "<pre>";
						print_r($search_result);
						if($search_result['count']<1)
						{
							$res= insert_data($table,$all_data);
							if($res['id']!=0)
							{
								$new++;	
							}		
						}
						else{
							//echo $all_data[$pkey];
							$res =update_data($table,$all_data, $all_data[$pkey],$pkey);
							if($res['status']=='success')
							{
								$change++;
							}
						}
						$res = array( 'status'=>'success', 'change'=>$change ,'new'=>$new ,'msg'=>" $new New Data and $change change found and updated."); 
				}
			}
			
		}
		else{
			$res = array( 'status'=>'error', 'change'=>$change ,'new'=>$new ,'msg'=>'Please upload a valid CSV file.'); 
			}
		return  $res;
	}	
	


function verify($user_type)
{
	$actual_link = "http://".$_SERVER['HTTP_HOST']; //$_SERVER['REQUEST_URI'];
	//die($actual_link);
	$current_page = basename($_SERVER['REQUEST_URI'], '?'. $_SERVER['QUERY_STRING']);
	if($user_type =='ADMIN') { 
	    global $admin_role;
	    $all_page = $admin_role;
	}
	else if($user_type =='CLIENT') { 
	    global $client_role;
	    $all_page = $client_role;
	}
	
	else{
	    die("Invalid User ! Don't Have Permission");
	}
	
	if (!array_search($current_page,$all_page))
	{
			die("Don't have Permission");
	}			
}

function add_column($table_name, $col_name, $data_type ='varchar(255)', $default =null )
	{
		global $con;
		$sql ="alter table $table_name add column $col_name $data_type $default"; 
		$res =mysqli_query($con,$sql) or die("Error in Adding Column". mysqli_error($con));
	}
function remove_column($table_name, $col_name )
	{
		global $con;
		$sql ="alter table $table_name drop column $col_name "; 
		$res =mysqli_query($con,$sql) or die("Error in Removing Column". mysqli_error($con));
	}
function insert_row($table_name)
	{
		global $con;
		global $user_id;
		$created_at= date('Y-m-d H:i:s');
		$result = get_multi_data($table_name, array('created_by'=>$user_id,'status'=>'AUTO'), ' order by id desc limit 1');
		if($result['count'] <1) 
		{
		$result = insert_data( $table_name, array('status'=>'AUTO','created_at'=>$created_at));
		$id = $result['id'];
		}
		else{
			$id = $result['data'][0]['id'];
		}		
		return array('table'=>$table_name,'id'=>$id);	
	}
function insert_data( $table_name, $ArrayData)
	{
		global $con;
		global $user_id;
		$created_at= date('Y-m-d H:i:s');
		//echo"<pre>";
		//print_r($ArrayData);
		$ArrayData['created_by'] =$user_id;
		$ArrayData['created_at'] =$created_at;
		$columns = implode(", ",array_keys($ArrayData));
		$escaped_values =array_values($ArrayData);
		foreach ($escaped_values as $newvalue)
		{
			$newvalues[] = "'".post_clean($newvalue)."'";	
		}
		//$data = mysqli_escape_string ($escaped_values);
		$values  = implode(", ", $newvalues);

		$sql = "INSERT IGNORE INTO $table_name ($columns) VALUES ($values)";
		
		$res =mysqli_query($con,$sql) or die("Error in Inserting Data". mysqli_error($con));
		$id = mysqli_insert_id($con);
		if(mysqli_affected_rows($con)>0)
		{
			$result['id'] =$id;	
			$result['status'] ='success';	
			$result['msg'] =" Data Inserted Successfully";
		}
		else{
			$result['id'] =0;	
			$result['status'] ='error';	
			$result['msg'] = mysqli_error($con);
		}
		return $result;	
	}

function update_data( $table_name, $ArrayData, $id, $pkey='id' )
	{
		global $con;
		global $user_id;
		$updated_at= date('Y-m-d H:i:s');
		if ($user_id=='')
		{
		    $user_id=0;
		}
		else 
		{
		        $ArrayData['created_by'] =$user_id;
		 }
		$ArrayData['updated_at'] =$updated_at;
		$cols = array();
 		foreach($ArrayData as $key=>$value) 
			{
				$newvalue = post_clean($value);
				$cols[] = "$key = '$newvalue'";
			}
		$sql = "UPDATE $table_name SET " . implode(', ', $cols) . " WHERE $pkey  ='".$id ."'";
		$res=mysqli_query($con,$sql) or mysqli_error($con);
		$num = mysqli_affected_rows($con);
		if($num>0)
		{
			$result['id'] =$id;	
			$result['status'] ='success';	
			$result['msg'] = $num." Record Updated Successfully";
		}
		else{
			$result['id'] =$id;	
			$result['status'] ='error';	
			$result['msg'] = "Sorry ! No Update Found" .mysqli_error($con);
		}
		return $result;	
	}
	
function update_multi_data( $table_name, $ArrayData, $whereArr )
	{
		global $con;
		$cols = array();
 		foreach($ArrayData as $key=>$value) 
			{
				$newvalue = post_clean($value);
				$cols[] = "$key = '$newvalue'";
			}
		
		foreach($whereArr as $key=>$value) 
			{
				$newvalue = post_clean($value);
				$where[] = "$key = '$newvalue'";
			}
			
		$sql = "UPDATE $table_name SET " . implode(', ', $cols) . " WHERE " .implode('and ', $where);
		$res=mysqli_query($con,$sql) or mysqli_error($con);
		$num = mysqli_affected_rows($con);
		if($num>0)
		{
			$result['status'] ='success';	
			$result['msg'] = $num." Multi Record Updated Successfully";
		}
		else{
			$result['status'] ='Fail';	
			$result['msg'] = " No Update found";
		}
		return $result;	
	}
	
function delete_data( $table_name, $id ,$pkey='id')
	{
		global $con;
		$sql = "delete from $table_name WHERE $pkey  ='".$id ."'";
		$res =mysqli_query($con,$sql) or die("Error in Deleting Data". mysqli_error($con));
		$num = mysqli_affected_rows($con);
		if($num >=1)
		{
		 $result['id']=$id;
		 $result['status']='success';
		 $result['msg'] =$num. " Record deleted successfully";
		}else{
			$result['id']=$id;
			$result['status']='error';
			$result['msg'] = "Sorry ! No record found to delete";
		}
		return $result;
	}
	
function delete_multi_data( $table_name, $whereArr)
	{
		global $con;
		foreach($whereArr as $key=>$value) 
			{
				$newvalue = preg_replace('/[^A-Za-z.@,:+0-9\-]/', ' ', $value);
				$where[] = "$key = '$newvalue'";
			}
		$sql = "delete from". $table_name ." WHERE " .implode('and ', $where);
		$res =mysqli_query($con,$sql) or die("Error in Getting Data". mysqli_error($con));
		$num = mysqli_affected_rows($con);
		if($num >=1)
		{
		 $result['id']=$id;
		 $result['status']='success';
		 $result['msg'] =$num. " Record deleted successfully";
		}else{
			$result['id']=$id;
			$result['status']='error';
			$result['msg'] = "Soory ! No Record found to delete";
		}
		return $result;
	}
function direct_sql($sql, $type='get')
	{
		global $con;
		$result = ['count' => 0, 'data' => null, 'status' => 'error'];
		if (!$con) return $result;
		try {
			$res = @mysqli_query($con, $sql);
			if (!$res) return $result;
			if ($type == 'set')
			{
				$ct = mysqli_affected_rows($con);
				$result['count'] = $ct;
				$result['status'] = 'success';
				$result['id'] = mysqli_insert_id($con);
			} else {
				$ct = mysqli_num_rows($res);	
				if ($ct >= 1)
				{
					$data = [];
					while ($row = mysqli_fetch_assoc($res))
					{
						$data[] = $row;
					}
					$result['count'] = $ct;
					$result['status'] = 'success';
					$result['data'] = $data;
				} else {
					$result['count'] = 0;
					$result['status'] = 'empty';
					$result['data'] = [];
				}
				if (is_object($res)) {
					mysqli_free_result($res);
				}
			}
		} catch (Throwable $e) {
			$result['count'] = 0;
			$result['data'] = null;
			$result['status'] = 'error';
			$result['error'] = $e->getMessage();
		}
		return $result;
	}
		
function get_all( $table_name, $column_list ='*', $whereArr =null, $orderby ='id' )
	{
		global $con;
		if($column_list <>'*'){
			$column_list =implode(',',$column_list);
		}
		
		if($whereArr <>null)
		{	
			foreach($whereArr as $key=>$value) 
			{
				$key =trim($key);
				$newvalue = preg_replace('/[^A-Za-z.@,:+0-9\-]/', ' ', $value);
				$where[] = "$key = '$newvalue'";
			}
			$sql = "SELECT $column_list FROM $table_name where status <>'AUTO' and " .implode('and ', $where);
		}
		else{
			$sql = "SELECT $column_list FROM $table_name where status <>'AUTO'order by $orderby";
		}
		
		$res = mysqli_query($con,$sql) or die("Error In Loading Data : ".mysqli_error($con));
		$ct =mysqli_num_rows($res);
		if ($ct >=1)
		{
			$data = [];
			while($row =mysqli_fetch_assoc($res))
			{
				$data[] = $row;
			}
			$result['count']=$ct;
			$result['status']='success';
			$result['data'] =$data;
		}	
		else{
			$result['count']=0;
			$result['status']='error';
			$result['data'] =null;
		}
		if (is_object($res)) {
			mysqli_free_result($res);
		}
		return $result;
	}
	
function get_data($table_name, $id , $field_name =null, $pkey ='id')
	{
		global $con;
		$result['count'] =0;
		$result['status'] ='error';
		$sql = "SELECT * FROM $table_name where $pkey ='$id' ";
		$res = mysqli_query($con,$sql) or die(" Data Information Error : ".mysqli_error($con));
		$ct = mysqli_num_rows($res);
		$result['count']=$ct;
		if ($ct >=1)
		{
			$row =mysqli_fetch_assoc($res);
			extract($row);
			if($field_name)
			{
				$result['status']='success';
				$result['data'] = $row[$field_name];
			}
			else{
				$result['status']='success';
				$result['data'] = $row;
			}
		}else{
			$result['count'] =0;
			$result['status']='success';
			$result['data'] = null;
		}
		if (is_object($res)) {
			mysqli_free_result($res);
		}
		return $result;
	}

function get_multi_data( $table_name, $whereArr , $order =null )
	{
		global $con;
		$where = [];
		foreach($whereArr as $key=>$value) 
		{
			$newvalue = preg_replace('/[^A-Za-z.@_,:+0-9\-]/', ' ', $value);
			$where[] = "$key = '$newvalue'";
		}
		
	    $sql = "select * from ". $table_name. " WHERE " .implode('and ', $where) .$order ;
		$res=mysqli_query($con,$sql) or mysqli_error($con);
		$num = mysqli_num_rows($res);
		if($num>0)
		{
			$data = [];
			while($row =mysqli_fetch_assoc($res))
			{
				$data[] =$row;
			}
			$result['status'] ='success';	
			$result['count'] = $num;
			$result['data'] = $data;
		}
		else{
			$result['status'] ='error';	
			$result['count'] = 0;
			$result['data'] = null;
		}
		if (is_object($res)) {
			mysqli_free_result($res);
		}
		return $result;	
	}		
	
function removespace($str)
		{
		$str =trim($str);
		return strtolower(preg_replace("/[^a-zA-Z0-9]+/", "_", $str));
		}
		
function addspace($str)
		{
		$str =trim($str);
		return ucwords(str_replace('_', ' ', $str));
		}
		
function dropdown($array_list, $selected =null)
		{
			foreach($array_list as $list)
			{
				?>
				<option value='<?php echo $list; ?>' <?php if($list ==$selected) echo "selected"; ?>><?php echo $list; ?></option>
				<?php
			}
		}
function dropdownlist($tablename,$value,$list,$selected =null, $list2=null)
		{
		global $con;
		$show2 =null;	   
		$i =0;
		$show2=null;
		$query ="select * from $tablename where status <> 'AUTO' order by $list";
		$res = mysqli_query( $con,$query) or die(" Creating Drop down Error : ".mysqli_error($con));
		while($row =mysqli_fetch_array($res))
		{
			$key =$row[$value];
			$show =$row[$list];
			
			
			if($list2 <> null)
			{
				$show2 =$row[$list2];
				$show2 = "[ " . $show2. "]";
			}
			
		?>
		<option value='<?php echo $key; ?>'<?php if($key ==$selected) echo "selected";?> ><?php echo $show ." ". $show2; ?></option>
		<?php
		}		
		}
function dropdownwhere($table_name,$id,$list,$whereArr, $selected =null)
		{
		global $con;

			foreach($whereArr as $key=>$value)
		{
		$newvalue = post_clean($value);
		$where[] = "$key = '$newvalue'";
		}

		$sql = "select * from ".  $table_name ." WHERE " .implode('and ', $where);
		$res=mysqli_query($con,$sql) or mysqli_error($con);
		while($row =mysqli_fetch_array($res))
		{
		$id_inner =$row[$id];
		$show =$row[$list];
		?>
		<option value='<?php echo $id_inner; ?>' <?php if($id_inner ==$selected) echo "selected";?> ><?php echo $show; ?></option>
		<?php
		}
		}
function dropdownwithkey($array_list, $selected =null)
		{
			foreach($array_list as $list)
			{
				$key = array_search ($list, $array_list);
                ?>
				<option value='<?php echo $key; ?>' <?php if($key ==$selected) echo "selected"; ?>><?php echo $list; ?></option>
				<?php
			}
		}
		
function checklist($name, $array_list, $selected=null, $height='160px')
{
$selected = explode(',',$selected);
echo "<div style='overflow-y:scroll;height:$height'>";
?>
<span class='btn btn-sm btn-info float-right'  onclick="selectall('<?php echo $name;?>')" ><i class='fa fa-check'></i></span><hr>
<?php
foreach(array_filter($array_list) as $list)
{
$checked =null;
$x = array_search(trim($list), array_map('trim', $selected));

if( $x >=-1){ $checked ='checked';}
?>
<div class="checkbox">
 <input type="checkbox" value="<?php echo $list;?>" id="Checkbox_<?php echo $list;?>" <?php echo $checked; ?> name='<?php echo $name.'[]';?>'>
 <label for="Checkbox_<?php echo $list;?>"><?php echo $list?></label>
</div>
<?php
}
echo "</div>";
}
		
function create_list($table_name, $field,  $whereArr =null)
		{
		global $con;
		$cols = array();
 		
		
	if($whereArr != null)
	{
		foreach($whereArr as $key=>$value) 
			{
				$newvalue = preg_replace('/[^A-Za-z.@,:+0-9\-]/', ' ', $value);
				$where[] = "$key = '$newvalue'";
			}
		$sql = "select distinct($field) from ". $table_name ." WHERE " .implode('and ', $where);
			
	}
	else{
		$sql = "select distinct($field) from ". $table_name;
	}
	
		$res = mysqli_query($con,$sql) or die(" Error IN create List : ".mysqli_error($con));
			if (mysqli_num_rows($res)>=1)
			{
				while($row =mysqli_fetch_assoc($res))
				{
					$list[] =$row[$field];
				}
			}
			else{
				return null;
			}
		return $list;
		}

		
function get_bal_msg()
		{
		global $auth_key_msg;	
		$api_url = 'http://mysms.msgclub.net/rest/services/sendSMS/getClientRouteBalance?AUTH_KEY='.$auth_key_msg;
		//  Initiate curl
		$ch = curl_init();
		// Disable SSL verification
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
		// Will return the response, if false it print the response
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		// Set the url
		curl_setopt($ch, CURLOPT_URL,$api_url);
		// Execute
		$result=curl_exec($ch);
		// Closing
		curl_close($ch);
		$data  =json_decode($result,true);
		return $data[0]['routeBalance'];	
		}	
		

function get_bal_sms()
		{
		global $auth_key_sms;	
		$api_url = 'http://sms.morg.in/api/balance.php?&type=4&authkey='.$auth_key_sms;
		//  Initiate curl
		$ch = curl_init();
		// Disable SSL verification
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
		// Will return the response, if false it print the response
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		// Set the url
		curl_setopt($ch, CURLOPT_URL,$api_url);
		// Execute
		$result=curl_exec($ch);
		// Closing
		curl_close($ch);
		$data  =json_decode($result,true);
		return $data;	
		}	
		
function bulk_msg($mobile_list, $sms, $count =1,  $smstype ='english')
{
	global $auth_key_msg;
	global $sender_id;
	
        $data  = array('smsContent'=>$sms, 'groupId'=>'', 'routeId'=>1,'mobileNumbers'=>$mobile_list,'senderId' =>$sender_id,'signature'=>'','smsContentType'=>$smstype);
        $text_sms  =json_encode($data);
        $curl = curl_init();
          curl_setopt_array($curl, array(
          CURLOPT_URL => "http://msg.morg.in/rest/services/sendSMS/sendGroupSms?AUTH_KEY=$auth_key_msg",
          CURLOPT_RETURNTRANSFER => true,
          CURLOPT_ENCODING => "",
          CURLOPT_MAXREDIRS => 10,
          CURLOPT_TIMEOUT => 30,
          CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
          CURLOPT_CUSTOMREQUEST => "POST",
          CURLOPT_POSTFIELDS => $text_sms,
          CURLOPT_HTTPHEADER => array(
            "Cache-Control: no-cache",
            "Content-Type: application/json"
            ),
            ));

	$response = curl_exec($curl);
	$err = curl_error($curl);

	curl_close($curl);

	if ($err) {
		$res['status'] ='error';
		$res['count'] =0;
		$res['msg'] =$err;
	} else {
	  
		$res['status'] ='success';
		$res['count'] =$count;
		$res['msg'] = $count ."SMS Send Successfully";
	}
	return $res;
}
function bulk_sms($mobileNumber, $message, $dlt_te_id = '1207173591949478780')
{
    global $auth_key_msg, $auth_key_sms, $sender_id;

    if (empty($mobileNumber) || empty($message)) {
        return false;
    }

    $activeAuthKey = !empty($auth_key_msg) ? $auth_key_msg : (!empty($auth_key_sms) ? $auth_key_sms : (getenv('SMS_AUTH_KEY') ?: ''));
    $activeSenderId = !empty($sender_id) ? $sender_id : 'OLAWIN';

    // Clean Indian 10-digit mobile number
    $cleanMobile = preg_replace('/[^0-9]/', '', (string)$mobileNumber);
    if (strlen($cleanMobile) >= 10) {
        $cleanMobile = substr($cleanMobile, -10);
    }

    $data = array(
        'smsContent' => $message,
        'groupId' => '',
        'routeId' => 1,
        'mobileNumbers' => $cleanMobile,
        'senderId' => $activeSenderId,
        'signature' => '',
        'smsContentType' => 'english'
    );

    $text_sms = json_encode($data);
    $curl = curl_init();
    curl_setopt_array($curl, array(
        CURLOPT_URL => "http://msg.morg.in/rest/services/sendSMS/sendGroupSms?AUTH_KEY=" . urlencode($activeAuthKey),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => "",
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 25,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => "POST",
        CURLOPT_POSTFIELDS => $text_sms,
        CURLOPT_HTTPHEADER => array(
            "Cache-Control: no-cache",
            "Content-Type: application/json"
        ),
    ));

    $response = curl_exec($curl);
    $curlErrNo = curl_errno($curl);
    $err = curl_error($curl);
    curl_close($curl);

    // Fallback strictly only if cURL connection completely failed (prevents duplicate SMS)
    if (($response === false || $curlErrNo !== 0) && !empty($err)) {
        $fallbackUrl = "http://msg.morg.in/rest/services/sendSMS/sendGroupSms?AUTH_KEY=" . urlencode($activeAuthKey);
        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/json\r\n",
                'content' => $text_sms,
                'timeout' => 15
            ]
        ]);
        $response = @file_get_contents($fallbackUrl, false, $context);
    }

    return $response;
}

/**
 * Send System Email using PHPMailer & Hostinger SMTP with fallback to mail()
 *
 * @param string $to_email Destination email address
 * @param string $to_name Destination recipient name
 * @param string $subject Email subject
 * @param string $body_html HTML message body
 * @return array ['status' => 'success'|'error', 'sent' => bool, 'transport' => string]
 */
function send_system_email($to_email, $to_name, $subject, $body_html) {
    $to_email = trim($to_email);
    if (empty($to_email) || !filter_var($to_email, FILTER_VALIDATE_EMAIL)) {
        return ['status' => 'error', 'sent' => false, 'msg' => 'Invalid email address'];
    }

    $mailer_file = __DIR__ . '/PHPMailer/PHPMailer.php';
    if (file_exists($mailer_file)) {
        require_once __DIR__ . '/PHPMailer/Exception.php';
        require_once __DIR__ . '/PHPMailer/PHPMailer.php';
        require_once __DIR__ . '/PHPMailer/SMTP.php';

        try {
            $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
            $mail->isSMTP();
            $mail->Host       = defined('SMTP_HOST') ? SMTP_HOST : 'smtp.hostinger.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = defined('SMTP_USER') && SMTP_USER !== '' ? SMTP_USER : (getenv('SMTP_USER') ?: '');
            $mail->Password   = defined('SMTP_PASS') && SMTP_PASS !== '' ? SMTP_PASS : (getenv('SMTP_PASS') ?: '');
            $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = defined('SMTP_PORT') ? intval(SMTP_PORT) : 587;
            $mail->Timeout    = 15;
            $mail->CharSet    = 'UTF-8';

            $from_email = defined('SYSTEM_FROM_EMAIL') && SYSTEM_FROM_EMAIL !== '' ? SYSTEM_FROM_EMAIL : (getenv('SYSTEM_FROM_EMAIL') ?: '');
            $from_name  = defined('SYSTEM_FROM_NAME') && SYSTEM_FROM_NAME !== '' ? SYSTEM_FROM_NAME : 'Online Law Security';

            if (!empty($from_email)) {
                $mail->setFrom($from_email, $from_name);
            }
            $mail->addAddress($to_email, $to_name ?: '');
            $reply_email = !empty($inst_email) ? $inst_email : (!empty($from_email) ? $from_email : (getenv('INST_EMAIL') ?: ''));
            if (!empty($reply_email)) {
                $mail->addReplyTo($reply_email, 'Online Law Support');
            }

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $body_html;

            $mail->send();
            return ['status' => 'success', 'sent' => true, 'transport' => 'SMTP'];
        } catch (\Exception $e) {
            error_log("PHPMailer SMTP Error: " . $e->getMessage());
        }
    }

    // Fallback to PHP native mail()
    $from_email = defined('SYSTEM_FROM_EMAIL') && SYSTEM_FROM_EMAIL !== '' ? SYSTEM_FROM_EMAIL : (getenv('SYSTEM_FROM_EMAIL') ?: '');
    $from_name  = defined('SYSTEM_FROM_NAME') && SYSTEM_FROM_NAME !== '' ? SYSTEM_FROM_NAME : 'Online Law Security';
    $reply_email = !empty($inst_email) ? $inst_email : (!empty($from_email) ? $from_email : (getenv('INST_EMAIL') ?: ''));

    $headers  = "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    if (!empty($from_email)) {
        $headers .= "From: {$from_name} <{$from_email}>\r\n";
    }
    if (!empty($reply_email)) {
        $headers .= "Reply-To: {$reply_email}\r\n";
    }
    $headers .= "X-Mailer: PHP/" . phpversion();

    $sent = @mail($to_email, $subject, $body_html, $headers);
    return ['status' => $sent ? 'success' : 'error', 'sent' => (bool)$sent, 'transport' => 'MAIL'];
}

/**
 * Send Two-Factor Authentication OTP to User via DLT SMS and Secure HTML Email.
 *
 * @param array $user User row from op_user
 * @param string $otp 6-digit numeric OTP code
 * @return array ['sms' => string|bool, 'email' => bool]
 */
function send_admin_otp($user, $otp) {
    global $inst_name, $noreply_email, $inst_email, $inst_url;

    $res = ['sms' => false, 'email' => false];

    // 1. Format SMS with exact approved TRAI DLT template (Template ID: 1207173591949478780)
    $name = !empty($user['full_name']) ? trim(explode(' ', $user['full_name'])[0]) : (!empty($user['user_name']) ? $user['user_name'] : 'User');
    $sms_text = "Dear " . $name . ",\n Your Online Law OTP / EVC / Password is: " . $otp . "\n \n Regards\n OLAWIN\n OfferPlant";
    $dlt_te_id = '1207173591949478780';

    if (!empty($user['user_mobile'])) {
        $res['sms'] = bulk_sms($user['user_mobile'], $sms_text, $dlt_te_id);
    }

    // 2. Format HTML Email
    if (!empty($user['user_email'])) {
        $user_email = trim($user['user_email']);
        $client_ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $time_str = date('d M Y, h:i A') . ' IST';

        $subject = "Your Online Law Verification Code: " . $otp;
        $html_body = "
        <div style='font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif; max-width: 540px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; overflow: hidden; box-shadow: 0 10px 25px rgba(0,0,0,0.06);'>
            <div style='background: linear-gradient(135deg, #1e3a8a, #0284c7); padding: 28px 24px; text-align: center; color: #ffffff;'>
                <h2 style='margin: 0 0 6px; font-size: 22px; font-weight: 700; letter-spacing: -0.5px;'>Online Law Admin</h2>
                <p style='margin: 0; font-size: 13.5px; opacity: 0.9;'>Two-Factor Sign-In Verification</p>
            </div>
            <div style='padding: 28px 24px; color: #334155; line-height: 1.6;'>
                <p style='margin: 0 0 14px; font-size: 15px;'>Hello <strong>" . htmlspecialchars($name) . "</strong>,</p>
                <p style='margin: 0 0 20px; font-size: 14px; color: #64748b;'>
                    A sign-in request was initiated for your administrator account on <strong>Online Law</strong>. Please enter the One-Time Password (OTP) below to authenticate:
                </p>
                <div style='background: #f8fafc; border: 2px dashed #cbd5e1; border-radius: 12px; padding: 18px; text-align: center; margin: 0 0 20px;'>
                    <span style='font-family: Courier New, monospace; font-size: 34px; font-weight: 800; letter-spacing: 8px; color: #0f172a; display: inline-block;'>" . htmlspecialchars($otp) . "</span>
                    <div style='margin-top: 6px; font-size: 12px; color: #64748b;'>Valid for 5 minutes (One-Time Use)</div>
                </div>
                <div style='background: #f1f5f9; border-radius: 8px; padding: 12px 16px; margin: 0 0 20px; font-size: 12.5px; color: #475569;'>
                    <strong>Security Details:</strong><br>
                    &bull; Time: " . htmlspecialchars($time_str) . "<br>
                    &bull; IP Address: " . htmlspecialchars($client_ip) . "
                </div>
                <p style='margin: 0; font-size: 12.5px; color: #dc2626;'>
                    <strong>Important:</strong> If you did not make this request, someone may know your password. Change your administrator credentials immediately.
                </p>
            </div>
            <div style='background: #f8fafc; padding: 14px; text-align: center; font-size: 11.5px; color: #94a3b8; border-top: 1px solid #e2e8f0;'>
                &copy; " . date('Y') . " Online Law &bull; OLAWIN Security Protection
            </div>
        </div>";

        $mail_res = send_system_email($user_email, $name, $subject, $html_body);
        $res['email'] = !empty($mail_res['sent']);
    }

    return $res;
}
function send_msg($number,$sms)
		{
			$res =null;
		if(preg_match('/^[6-9]{1}[0-9]{9}+$/', $number) ==1)
			{
			$no ='91'.urlencode($number);
			$msg = substr(urlencode($sms),0,340);
			global $sender_id;
			global $auth_key_msg;
			$ch = curl_init();
			curl_setopt($ch,CURLOPT_RETURNTRANSFER,1);
			curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
	    	$url ="http://msg.morg.in/rest/services/sendSMS/sendGroupSms?AUTH_KEY=$auth_key_msg&message=$msg&senderId=$sender_id&routeId=1&mobileNos=$no&smsContentType=english";
			curl_setopt($ch,CURLOPT_URL, $url);
	    	$res= curl_exec($ch);
			curl_close($ch);
			
			}
			return $res;
		}	
function send_sms($number,$sms)
		{
			$res =null;
		if(preg_match('/^[6-9]{1}[0-9]{9}+$/', $number) ==1)
			{
			$no =urlencode($number);
			$msg = substr(urlencode($sms),0,340);
			global $sender_id;
			global $auth_key_sms;
			$ch = curl_init();
			curl_setopt($ch,CURLOPT_RETURNTRANSFER,1);
			curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
			$url ="http://sms.morg.in/api/sendhttp.php?authkey=$auth_key_sms&mobiles=$no&message=$msg&sender=$sender_id&route=4&country=91";
	    	curl_setopt($ch,CURLOPT_URL, $url);
	    	$res= curl_exec($ch);
			curl_close($ch);
			
			}
			return $res;
		}		
function uploadimg ($file_name , $imgkey = 'rand', $target_dir = "uploads")
    {
        $res = ['id' => 0, 'status' => 'error', 'msg' => ''];
        
        if (empty($_FILES[$file_name]['name'])) {
            $res['msg'] = 'Please select a file to upload.';
            return $res;
        }

        // Strict security & extension validation (blocks .php, .bat, .exe, scripts, etc.)
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'pdf'];
        $val = validate_uploaded_file($_FILES[$file_name], $allowedExtensions, 5 * 1024 * 1024);
        if (!$val['safe']) {
            $res['msg'] = $val['error'];
            return $res;
        }

        if ($imgkey === 'rand') { $imgkey = rand(10000, 99999); }
        $safeName = sanitize_uploaded_filename($_FILES[$file_name]["name"]);
        $target_file = $imgkey . "_" . $safeName;

        // Verify directory
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0755, true);
        }

        $imageFileType = $val['extension'];

        // If claimed to be image, verify with getimagesize
        if (in_array($imageFileType, ['jpg', 'jpeg', 'png', 'webp', 'gif'])) {
            $check = @getimagesize($_FILES[$file_name]["tmp_name"]);
            if ($check === false) {
                $res['msg'] = "File is not a valid image.";
                return $res;
            }
        }

        $fullPath = rtrim($target_dir, '/') . '/' . $target_file;
        if (move_uploaded_file($_FILES[$file_name]["tmp_name"], $fullPath)) {
            $res['msg'] = "The file " . htmlspecialchars($safeName) . " has been uploaded.";
            $res['id'] = $target_file;
            $res['status'] = 'success';
        } else {
            $res['msg'] = "Sorry, there was an error saving your uploaded file.";
        }

        return $res;
    }


function rowcount($table, $field_name='id') // unique count
{
	global $con;
	$query ="SELECT distinct($field_name) from $table where status<>'AUTO'";
	$res = mysqli_query($con,$query) or die(" Count Error : ".mysqli_error($con));
	$count  = mysqli_num_rows($res);
	return $count;
}	

function rowcount_new($table_name, $opt_name,$opt_value, $type=null)
{
	if($type ==null)
	{
		$res = get_all($table_name,'*',array($opt_name=>$opt_value));
	}
	else{
		$res = get_all($table_name,'*',array($opt_name=>$opt_value,'type'=>$type));
	}
	return $res['count'];
}
function advocatecount($opt_name,$opt_value, $type=null)
{
	if($type ==null)
	{
		$res = get_all('advocate','*',array($opt_name=>$opt_value));
	}
	else{
		$res = get_all('advocate','*',array($opt_name=>$opt_value,'type'=>$type));
	}
	return $res['count'];
}

function rtfmail($to, $subject, $msg) // single email 
		// rtfmail('xyz@abc.com', 'Email Subject', 'Email Body' ) // example 
	{
	global $inst_logo;
	global $inst_name;
	global $inst_email;
	global $noreply_email;
	global $inst_url;
	global $inst_address1;
	global $inst_address2;
	 
	// To send HTML mail, the Content-type header must be set
	$headers  = 'MIME-Version: 1.0' . "\r\n";
	$headers .= 'Content-type: text/html; charset=iso-8859-1' . "\r\n";
	 
	// Create email headers
	$headers .= 'From: MyAdv India Updates '.$noreply_email."\r\n".
		'Reply-To: '.$inst_email."\r\n" .
		'X-Mailer: PHP/' . phpversion();
	 
	// Compose a simple HTML email message
	$message = '<html><body>';
	$message .= "<table width='800px' cellpadding='20px' cellspacing='0px' border='1' rules='all'>";
	$message .= "<tr><td colspan='5' aling='center' valign='middle'><img src='".$inst_url.$inst_logo."' alt='MyAdv India Logo'/> <h3>$inst_name </h3></td></tr>";
	$message .= "<tr><td colspan='5' aling='center'><p>".$inst_address1. $inst_address2 ."<br> ". $inst_email ."|". $inst_url ."</p></td></tr>";
	$message .= "<tr><td colspan='5' aling='center' valign='top' height='350px'><p> $msg </p></td></tr>";
	$message .= "<tr><td colspan='5' bgcolor='skyblue' align='left'>Regards, <br> $inst_name  <br> $inst_email | $inst_url | $inst_facebook | $inst_twitter </p></td></tr>";
	$message .= '</table>';
	$message .= '</body></html>';
	 
	// Sending email via Hostinger SMTP / PHPMailer with native fallback
	$smtp_res = send_system_email($to, '', $subject, $message);
	if (!empty($smtp_res['sent'])) {
		return 'Your mail has been sent successfully.';
	} elseif (mail($to, $subject, $message, $headers)) {
		return 'Your mail has been sent successfully.';
	} else {
		return 'Unable to send email. Please try again.';
	}
}

function api_call ($api_url)
		{
		//  Initiate curl
		$ch = curl_init();
		// Disable SSL verification
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
		// Will return the response, if false it print the response
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		// Set the url
		curl_setopt($ch, CURLOPT_URL,$api_url);
		// Execute
		$result=curl_exec($ch);
		// Closing
		curl_close($ch);
		return $result;
		}
		
function qrcode( $data) {
	
	$PNG_TEMP_DIR = dirname(__FILE__).DIRECTORY_SEPARATOR.'qrcode'.DIRECTORY_SEPARATOR;
    
    //html PNG location prefix
    $PNG_WEB_DIR = 'qrcode/';

    include "assets/lib/qrlib.php";    
    //ofcourse we need rights to create temp dir
    if (!file_exists($PNG_TEMP_DIR)) mkdir($PNG_TEMP_DIR);
    
    
    $filename = $PNG_TEMP_DIR.'test.png';
    $errorCorrectionLevel = 'H';
    $matrixPointSize = 4;
   
    if (isset($data)) { 
    
        //it's very important!
        if (trim($data) == '')
            die('data cannot be empty! <a href="?">back</a>');
            
        // user data
        $filename = $PNG_TEMP_DIR.'OFFERPLANT'.md5($data.'|'.$errorCorrectionLevel.'|'.$matrixPointSize).'.png';
        QRcode::png($data, $filename, $errorCorrectionLevel, $matrixPointSize, 2);    
        
    } else {    
    
        //default data
        echo 'You can provide data in GET parameter: <a href="?data=like_that">like that</a><hr/>';    
        QRcode::png('PHP QR Code :)', $filename, $errorCorrectionLevel, $matrixPointSize, 2);    
        
    }       
    //display generated file
    //echo '<img src="'.$PNG_WEB_DIR.basename($filename).'" />';  
    return $PNG_WEB_DIR.basename($filename);  
    }
	
function getvid($url)
		{
			parse_str( parse_url( $url, PHP_URL_QUERY ), $my_array_of_vars );
			return $my_array_of_vars['v'];    
		}
	// Whatsapp API
function wasend($number,$sms, $ctype='text')
		{
		if(preg_match('/^[6-9]{1}[0-9]{9}+$/', $number) ==1)
			{
			global $wakey;
			$no =urlencode($number);
			$msg = substr(urlencode($sms),0,2000);
			global $sender_id;
			$ch = curl_init();
			curl_setopt($ch,CURLOPT_RETURNTRANSFER,1);
			curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
	    	$url ="https://www.whatsappapi.in/api?token=$wakey&action=$ctype&from=$sender_id&country=91&to=$no&uid=5d7622f36b80b&$ctype=$msg";
			curl_setopt($ch,CURLOPT_URL, $url);
	    	$res= curl_exec($ch);
			curl_close($ch);
			}
			//return $res;
		}	
		
		
/* =============== END of OfferPlant Master Function ===============*/

function profilecount($id)
{
	
	if(!isset($_SESSION['counter']))
	{
		$sql = "update advocate set counter =counter +1 where id = '$id'";
		direct_sql($sql,'set');
		$_SESSION['counter'] =$id;
	}
	else{
		
		if($_SESSION['counter'] !=$id)
		{
		$sql = "update advocate set counter =counter +1 where id = '$id'";
		direct_sql($sql,'set');
		$_SESSION['counter'] =$id;	
		}	
	}
	//return get_data('advocate',$id,'counter')['data'];
}



function statelist()
{
	$state_list = create_list('advocate','state_code');
	foreach($state_list as $state_code)
	{
		$state_name = get_data('state',$state_code, 'name','code')['data'];
		echo "<option value='$state_code'> $state_name </option>";
	}
}

function univlist($state_code, $selected =null)
{
	$univ_list = get_all('university', '*', array('state_code'=> $state_code))['data'];
	foreach($univ_list as $univ)
	{
		$sel =null;
		if($univ['code'] ==$selected){ $sel ='selected';}
		echo "<option value='".$univ['code']."' $sel >". ucwords(strtolower($univ['name'])) ."</option>";
	}
}


function collegelist($univ_code, $selected =null)
{
	
	$college_list = get_all('college', '*', array('univ_code'=> $univ_code))['data'];
	foreach($college_list as $college)
	{
		$sel =null;
		if($college['code'] ==$selected){ $sel ='selected';}
		echo "<option value='".$college['code']."'". $sel." >". ucwords(strtolower($college['name'])) ."</option>";
	}
}


function totalviews()
{
	$sql = "select sum(counter) from  advocate";
	$res = direct_sql($sql)['data'];
	$data  = $res[0]['sum(counter)'];
	//print_r($res);
	return $data;
}

// function districtlist()
// {
	// $state_list = create_list('advocate','state_code');
	// foreach($state_list as $state_code)
	// {
		// $state_name = get_data('state',$state_code, 'state_name','state_code')['data'];
		// echo "<option value='$state_code'> $state_name </option>";
	// }
// }

function slug($text)
{
  // replace non letter or digits by -
  $text = preg_replace('~[^\pL\d]+~u', '-', $text);

  // transliterate
  $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);

  // remove unwanted characters
  $text = preg_replace('~[^-\w]+~', '', $text);

  // trim
  $text = trim($text, '-');

  // remove duplicate -
  $text = preg_replace('~-+~', '-', $text);

  // lowercase
  $text = strtolower($text);

  if (empty($text)) {
    return 'n-a';
  }

  return $text;
}


function profileslug($id)
{
	$res = get_data('advocate', $id);
	if($res['count']>0)
	{
	$dist = get_data('district', $res['data']['district_code'], 'name','code')['data'];
	$url = "advocate ".$res['data']['name']. " ".  $res['data']['address'] . " " .$dist." ". $res['data']['e_year'] ;
	return slug($url);
	}
}

function advname($id)
{
	$res = get_data('advocate', $id);
	$icon = null;
	if($res['count']>0)
	{
		if($res['data']['type'] !='ACTIVE')
		{
			$icon = "&nbsp; <img src='images/icon/".$res['data']['type'].".png' height='20px' title='".$res['data']['type']."'>";
		}
	return 	$res['data']['name'] . $icon ;
	}
}

function advphoto($id)
{
	$res = get_data('advocate', $id);
	$icon = null;
	if($res['count']>0)
	{
		if($res['data']['type'] !='ACTIVE')
		{
			$icon = "&nbsp; <img src='upload/".$res['data']['photo']."' alt='".$res['data']['photo']."' class='img-thumbnail' width='80px' >";
		}
		elseif(!isset($_SESSION['user_key'])){
			$icon = "<img src='images/icon/advocate.jpg' width='120px' data-toggle='tooltip' data-placement='bottom' title='login to see photo' class='img-fluid mx-auto d-block' >";
		}else{
			$icon = "<img src='images/icon/advocate.jpg' width='120px' data-toggle='tooltip' data-placement='bottom' title='Photo Unavailable' class='img-fluid mx-auto d-block' >";
		}
	return 	$icon ;
	}
}


function advdist($id)
{
	$res = get_data('advocate', $id);
	if($res['count']>0)
	{
	return $dist = get_data('district', $res['data']['district_code'], 'name','code')['data'];
	}
}

function advstate($id)
{
	$res = get_data('advocate', $id);
	if($res['count']>0)
	{
	return $dist = get_data('state', $res['data']['state_code'], 'name','code')['data'];
	}
}

function advbc($id)
{
	$res = get_data('advocate', $id);
	if($res['count']>0)
	{
	return $bc_name = get_data('bc', $res['data']['bc_id'], 'name','id')['data'];
	}
}

function advuniv($id)
{
	$res = get_data('advocate', $id);
	if($res['count']>0)
	{
	return $university_name = get_data('university', $res['data']['univ_code'], 'name','code')['data'];
	}
}

function advcollege($id)
{
	$res = get_data('advocate', $id);
	if($res['count']>0)
	{
	return $college_name = get_data('college', $res['data']['college_code'], 'name','code')['data'];
	}
}

function profilelink($id)
{
	$res = get_data('advocate', $id);
	if($res['count']>0)
	{
	extract($res['data']);
	$slug = profileslug($id);
	return $link = $slug.'&link='.encode('id='.$id.'&name='.$name);
	}
}

function expcount($id)
{
	$e_year = get_data('advocate',$id,'e_year')['data'];
	if($e_year !=0 && $e_year >1950)
	{
		$gap = date('Y') - $e_year;
	}
	else{
		$gap ='experience not updated';
	}
    return $gap;
}

function lastupdate($id)
{
	$res = get_data('advocate', $id);
	if($res['count']>0)
	{
	$date = new DateTime($res['data']['updated_at']);
	$now = new DateTime();
	//echo $date->diff($now)->format("%d days, %h hours and %i minuts");
	return $date->diff($now)->format("%d days, %h hours and %i minutes ago");
	//return $date->diff($now)->format("%d days ago ");
	}
}

/*-------- NIC 2025 Helper Functions ---------*/
function get_nic_details($code_or_cin) {
    global $con;
    $codeOrCin = trim($code_or_cin);
    $result = [
        'section' => null,
        'division' => null,
        'group' => null,
        'class' => null,
        'subclass' => null,
        'primary_title' => '',
        'primary_level' => '',
        'primary_code' => ''
    ];

    if (empty($codeOrCin)) return $result;

    static $nic_cache = [];
    if (isset($nic_cache[$codeOrCin])) {
        return $nic_cache[$codeOrCin];
    }

    $divCode = '';
    $classCode = '';

    // If it's a CIN (starts with U/L followed by 5 digits)
    if (preg_match('/^[UL](\d{5})/i', $codeOrCin, $m)) {
        $cin5 = $m[1];
        $divCode = substr($cin5, 0, 2);
        $grpCode = substr($cin5, 0, 3);
        $classCode = substr($cin5, 0, 4);

        $cin5_esc = mysqli_real_escape_string($con, $cin5);
        $qSub = mysqli_query($con, "SELECT * FROM `nic` WHERE (code LIKE '{$cin5_esc}%' OR code_5digit = '{$cin5_esc}' OR code = '{$cin5_esc}') AND level = 'SUBCLASS' ORDER BY code ASC LIMIT 1");
        if ($qSub && $rSub = mysqli_fetch_assoc($qSub)) {
            $result['subclass'] = $rSub;
        }

        $cls_esc = mysqli_real_escape_string($con, $classCode);
        $qCls = mysqli_query($con, "SELECT * FROM `nic` WHERE code = '{$cls_esc}' AND level = 'CLASS' LIMIT 1");
        if ($qCls && $rCls = mysqli_fetch_assoc($qCls)) {
            $result['class'] = $rCls;
        }

        $grp_esc = mysqli_real_escape_string($con, $grpCode);
        $qGrp = mysqli_query($con, "SELECT * FROM `nic` WHERE code = '{$grp_esc}' AND level = 'GROUP' LIMIT 1");
        if ($qGrp && $rGrp = mysqli_fetch_assoc($qGrp)) {
            $result['group'] = $rGrp;
        }
    } elseif (strlen($codeOrCin) >= 5 && is_numeric($codeOrCin)) {
        // 5 or 6 digit subclass code
        $sub_esc = mysqli_real_escape_string($con, $codeOrCin);
        $qSub = mysqli_query($con, "SELECT * FROM `nic` WHERE (code = '{$sub_esc}' OR code LIKE '{$sub_esc}%' OR code_5digit = '{$sub_esc}') AND level = 'SUBCLASS' LIMIT 1");
        if ($qSub && $rSub = mysqli_fetch_assoc($qSub)) {
            $result['subclass'] = $rSub;
            $classCode = $rSub['class_code'] ?: substr($codeOrCin, 0, 4);
            $grpCode = $rSub['group_code'] ?: substr($codeOrCin, 0, 3);
            $divCode = $rSub['division_code'] ?: substr($codeOrCin, 0, 2);
        } else {
            $classCode = substr($codeOrCin, 0, 4);
            $grpCode = substr($codeOrCin, 0, 3);
            $divCode = substr($codeOrCin, 0, 2);
        }

        if (!empty($classCode)) {
            $cls_esc = mysqli_real_escape_string($con, $classCode);
            $qCls = mysqli_query($con, "SELECT * FROM `nic` WHERE code = '{$cls_esc}' AND level = 'CLASS' LIMIT 1");
            if ($qCls && $rCls = mysqli_fetch_assoc($qCls)) $result['class'] = $rCls;
        }
        if (!empty($grpCode)) {
            $grp_esc = mysqli_real_escape_string($con, $grpCode);
            $qGrp = mysqli_query($con, "SELECT * FROM `nic` WHERE code = '{$grp_esc}' AND level = 'GROUP' LIMIT 1");
            if ($qGrp && $rGrp = mysqli_fetch_assoc($qGrp)) $result['group'] = $rGrp;
        }
    } elseif (strlen($codeOrCin) === 4 && is_numeric($codeOrCin)) {
        $classCode = $codeOrCin;
        $grpCode = substr($codeOrCin, 0, 3);
        $divCode = substr($codeOrCin, 0, 2);
        $cls_esc = mysqli_real_escape_string($con, $classCode);
        $qCls = mysqli_query($con, "SELECT * FROM `nic` WHERE code = '{$cls_esc}' AND level = 'CLASS' LIMIT 1");
        if ($qCls && $rCls = mysqli_fetch_assoc($qCls)) $result['class'] = $rCls;
        $grp_esc = mysqli_real_escape_string($con, $grpCode);
        $qGrp = mysqli_query($con, "SELECT * FROM `nic` WHERE code = '{$grp_esc}' AND level = 'GROUP' LIMIT 1");
        if ($qGrp && $rGrp = mysqli_fetch_assoc($qGrp)) $result['group'] = $rGrp;
    } elseif (strlen($codeOrCin) === 3 && is_numeric($codeOrCin)) {
        $grpCode = $codeOrCin;
        $divCode = substr($codeOrCin, 0, 2);
        $grp_esc = mysqli_real_escape_string($con, $grpCode);
        $qGrp = mysqli_query($con, "SELECT * FROM `nic` WHERE code = '{$grp_esc}' AND level = 'GROUP' LIMIT 1");
        if ($qGrp && $rGrp = mysqli_fetch_assoc($qGrp)) $result['group'] = $rGrp;
    } elseif (strlen($codeOrCin) <= 2 && is_numeric($codeOrCin)) {
        $divCode = str_pad($codeOrCin, 2, '0', STR_PAD_LEFT);
    } elseif (preg_match('/^[A-U]$/i', $codeOrCin)) {
        $sec_esc = strtoupper($codeOrCin);
        $qSec = mysqli_query($con, "SELECT * FROM `nic` WHERE code = '{$sec_esc}' AND level = 'SECTION' LIMIT 1");
        if ($qSec && $rSec = mysqli_fetch_assoc($qSec)) {
            $result['section'] = $rSec;
        }
    }

    if (!empty($divCode)) {
        $div_esc = mysqli_real_escape_string($con, $divCode);
        $qDiv = mysqli_query($con, "SELECT * FROM `nic` WHERE code = '{$div_esc}' AND level = 'DIVISION' LIMIT 1");
        if ($qDiv && $rDiv = mysqli_fetch_assoc($qDiv)) {
            $result['division'] = $rDiv;
            $secCode = $rDiv['section_code'];
            if (!empty($secCode)) {
                $sec_esc = mysqli_real_escape_string($con, $secCode);
                $qSec = mysqli_query($con, "SELECT * FROM `nic` WHERE code = '{$sec_esc}' AND level = 'SECTION' LIMIT 1");
                if ($qSec && $rSec = mysqli_fetch_assoc($qSec)) {
                    $result['section'] = $rSec;
                }
            }
        }
    }

    if (!empty($result['subclass'])) {
        $result['primary_title'] = $result['subclass']['title'];
        $result['primary_level'] = 'Sub-Class (' . $result['subclass']['code'] . ')';
        $result['primary_code'] = $result['subclass']['code'];
    } elseif (!empty($result['class'])) {
        $result['primary_title'] = $result['class']['title'];
        $result['primary_level'] = 'Class (' . $result['class']['code'] . ')';
        $result['primary_code'] = $result['class']['code'];
    } elseif (!empty($result['group'])) {
        $result['primary_title'] = $result['group']['title'];
        $result['primary_level'] = 'Group (' . $result['group']['code'] . ')';
        $result['primary_code'] = $result['group']['code'];
    } elseif (!empty($result['division'])) {
        $result['primary_title'] = $result['division']['title'];
        $result['primary_level'] = 'Division (' . $result['division']['code'] . ')';
        $result['primary_code'] = $result['division']['code'];
    }

    $nic_cache[$codeOrCin] = $result;
    return $result;
}

function get_all_nic_divisions() {
    global $con;
    static $divisions_cache = null;
    if ($divisions_cache !== null) {
        return $divisions_cache;
    }
    $res = mysqli_query($con, "SELECT code, title, section_code FROM `nic` WHERE level = 'DIVISION' AND status = 'ACTIVE' ORDER BY code ASC");
    $list = [];
    if ($res) {
        while ($r = mysqli_fetch_assoc($res)) {
            $list[] = $r;
        }
        mysqli_free_result($res);
    }
    $divisions_cache = $list;
    return $divisions_cache;
}

/**
 * Company Incorporation URL Slug Helper
 * Generates SEO-friendly slug combining company name and CIN (e.g. "kalpavriksha-partners-llp-adb-7416")
 */
function company_slug($name, $cin) {
    $clean_cin = slug($cin);
    $clean_name = slug($name);
    // If name is empty, 'n-a', or contains no alphabetic characters (e.g. numeric timestamp serials), omit it from slug
    if (empty($clean_name) || $clean_name === 'n-a' || !preg_match('/[a-z]/i', $clean_name)) {
        return $clean_cin;
    }
    return $clean_name . '-' . $clean_cin;
}

/**
 * Get full URL for a company incorporation record
 */
function company_url($name_or_row, $cin = null) {
    global $base_url;
    if (is_array($name_or_row)) {
        $name = $name_or_row['company_name'] ?? '';
        $cin = $name_or_row['cin'] ?? '';
    } else {
        $name = $name_or_row;
    }
    $slug = company_slug($name, $cin);
    return $base_url . 'company-incorporation/' . $slug;
}

/**
 * Get dynamic active filter for companies_incorporated
 * Checks if status column exists in table to avoid unknown column fatal errors
 */
function get_company_status_filter() {
    global $con;
    static $status_clause = null;
    if ($status_clause !== null) {
        return $status_clause;
    }
    $is_admin = (check_admin_auth(false) !== false);
    if ($is_admin) {
        $status_clause = "1=1";
        return $status_clause;
    }
    $has_col = false;
    if ($con) {
        try {
            $chk = @mysqli_query($con, "SHOW COLUMNS FROM `companies_incorporated` LIKE 'status'");
            if ($chk && mysqli_num_rows($chk) > 0) {
                $has_col = true;
                mysqli_free_result($chk);
            }
        } catch (Throwable $e) {}
    }
    $status_clause = $has_col ? "(status = 'ACTIVE' OR status IS NULL OR status = '')" : "1=1";
    return $status_clause;
}

/**
 * Resolve company record from CIN, LLPIN, FCIN, or composite name-cin slug
 */
function resolve_company_incorporation($param) {
    global $con;
    $param = trim($param);
    if (empty($param)) return null;

    $safe = mysqli_real_escape_string($con, $param);
    $active_filter = get_company_status_filter();
    
    // 1. Direct CIN match (e.g. U88100ME2026NPL476032, ADB-7416, F07073)
    $res = direct_sql("SELECT * FROM companies_incorporated WHERE cin = '$safe' AND $active_filter LIMIT 1");
    if ($res['count'] > 0) return $res['data'][0];

    // 2. Check 21-char Indian CIN from end of slug: e.g. u88100me2026npl476032
    if (preg_match('/([lu][0-9]{5}[a-z]{2}[0-9]{4}[a-z]{3}[0-9]{6})$/i', $param, $m)) {
        $cin_cand = mysqli_real_escape_string($con, strtoupper($m[1]));
        $res = direct_sql("SELECT * FROM companies_incorporated WHERE cin = '$cin_cand' AND $active_filter LIMIT 1");
        if ($res['count'] > 0) return $res['data'][0];
    }

    // 3. Check LLPIN from end: e.g. adb-7416 or adb7416
    if (preg_match('/([a-z]{3})-?([0-9]{4,8})$/i', $param, $m)) {
        $llp_cand1 = mysqli_real_escape_string($con, strtoupper($m[1] . '-' . $m[2]));
        $res = direct_sql("SELECT * FROM companies_incorporated WHERE cin = '$llp_cand1' AND $active_filter LIMIT 1");
        if ($res['count'] > 0) return $res['data'][0];

        $llp_cand2 = mysqli_real_escape_string($con, strtoupper($m[1] . $m[2]));
        $res = direct_sql("SELECT * FROM companies_incorporated WHERE cin = '$llp_cand2' AND $active_filter LIMIT 1");
        if ($res['count'] > 0) return $res['data'][0];
    }

    // 4. Check Foreign FCRN from end: e.g. f07073
    if (preg_match('/(f[0-9]{5,8})$/i', $param, $m)) {
        $f_cand = mysqli_real_escape_string($con, strtoupper($m[1]));
        $res = direct_sql("SELECT * FROM companies_incorporated WHERE cin = '$f_cand' AND $active_filter LIMIT 1");
        if ($res['count'] > 0) return $res['data'][0];
    }

    // 5. Fallback: try taking the last segment after '-'
    $parts = explode('-', $param);
    if (count($parts) > 1) {
        $last_part = mysqli_real_escape_string($con, strtoupper(end($parts)));
        $res = direct_sql("SELECT * FROM companies_incorporated WHERE cin = '$last_part' AND $active_filter LIMIT 1");
        if ($res['count'] > 0) return $res['data'][0];
        
        // try last two parts for LLP e.g. ADB and 7416
        if (count($parts) >= 2) {
            $last_two = mysqli_real_escape_string($con, strtoupper($parts[count($parts)-2] . '-' . $parts[count($parts)-1]));
            $res = direct_sql("SELECT * FROM companies_incorporated WHERE cin = '$last_two' AND $active_filter LIMIT 1");
            if ($res['count'] > 0) return $res['data'][0];
        }
    }

    return null;
}

/**
 * -------------------------------------------------------------
 * Site Settings & Analytics Configuration Helpers
 * -------------------------------------------------------------
 */
function init_settings_table() {
    global $con;
    if (!$con) return;
    try {
        $table_sql = "CREATE TABLE IF NOT EXISTS site_settings (
            setting_key VARCHAR(100) NOT NULL PRIMARY KEY,
            setting_value LONGTEXT NULL,
            setting_group VARCHAR(50) DEFAULT 'general',
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
        @mysqli_query($con, $table_sql);
    } catch (Throwable $e) {
        // Table creation fail-safe
    }
}

/**
 * Sanitize Custom Code
 * Defensively strips hidden blackhat SEO link injections and spam backlink farms
 * while strictly preserving legitimate tracking scripts, analytics, and widgets.
 */
function sanitize_custom_code($code) {
    if (empty($code) || !is_string($code)) return '';
    // 1. Remove hidden containers (display:none, visibility:hidden, left:-9999px, opacity:0)
    $re_containers = '#<(div|section|span|p)[^>]*style=["\'][^"\']*(?:display\s*:\s*none|left\s*:\s*-[0-9]+px|visibility\s*:\s*hidden|opacity\s*:\s*0)[^"\']*["\'][^>]*>.*?(?:</\1>\s*)+#is';
    $cleaned = preg_replace($re_containers, '', $code);

    // 2. Remove known injected spam domains & link farms
    $spam_domains = 'cerrajerosestepona\.com|paus39|kepiting78|recodesarectificados\.com|owitnigeria\.org|lagreatcaribbeanhotel\.com|geosystemsng\.com|nagarparishadniwari\.co\.in|azadtankercompany\.com|truetips\.online|ogjwjyiwkq\.buzz|qgelnkumlb\.buzz';
    $cleaned = preg_replace('#<a\s+[^>]*href=["\'][^"\']*(?:' . $spam_domains . ')[^"\']*["\'][^>]*>.*?</a>#is', '', $cleaned);

    // 3. Clean any orphaned empty tags
    $cleaned = preg_replace('#<(div|p|span)[^>]*>\s*</\1>#is', '', $cleaned);
    return trim($cleaned);
}

function get_all_settings() {
    global $con;
    static $cached_settings = null;
    if ($cached_settings !== null) {
        return $cached_settings;
    }
    $cached_settings = [];
    if ($con) {
        try {
            init_settings_table();
            $res = @mysqli_query($con, "SELECT setting_key, setting_value FROM site_settings");
            if ($res) {
                $heal_keys = [];
                while ($row = mysqli_fetch_assoc($res)) {
                    $key = $row['setting_key'];
                    $val = $row['setting_value'];

                    // Auto-sanitize custom code keys if spam is detected
                    if (in_array($key, ['footer_custom_code', 'header_custom_code']) && !empty($val)) {
                        $cleaned = sanitize_custom_code($val);
                        if ($cleaned !== $val) {
                            $val = $cleaned;
                            $heal_keys[] = $key;
                        }
                    }

                    $cached_settings[$key] = $val;
                }
                mysqli_free_result($res);

                // Self-heal: Permanently remove injected spam from database
                if (!empty($heal_keys)) {
                    foreach ($heal_keys as $hk) {
                        $safe_hk = mysqli_real_escape_string($con, $hk);
                        $safe_hv = mysqli_real_escape_string($con, $cached_settings[$hk] ?? '');
                        @mysqli_query($con, "UPDATE site_settings SET setting_value = '$safe_hv' WHERE setting_key = '$safe_hk'");
                    }
                }
            }
        } catch (Throwable $e) {
            // Fail-safe: DB query failure should never crash page rendering
        }
    }
    return $cached_settings;
}

function get_setting($key, $default = '') {
    $settings = get_all_settings();
    return (isset($settings[$key]) && $settings[$key] !== '') ? $settings[$key] : $default;
}

function set_setting($key, $value, $group = 'general') {
    global $con;
    if (!$con) return false;
    try {
        init_settings_table();
        $safe_key = mysqli_real_escape_string($con, trim($key));
        $safe_val = mysqli_real_escape_string($con, $value);
        $safe_grp = mysqli_real_escape_string($con, trim($group));
        $sql = "INSERT INTO site_settings (setting_key, setting_value, setting_group) 
                VALUES ('$safe_key', '$safe_val', '$safe_grp')
                ON DUPLICATE KEY UPDATE setting_value = '$safe_val', setting_group = '$safe_grp'";
        return @mysqli_query($con, $sql);
    } catch (Throwable $e) {
        return false;
    }
}

/**
 * Render Responsive Google AdSense Slot
 * @param string $slot_type Type: 'horizontal', 'rectangle', 'in_content', 'multiplex', 'sidebar'
 * @param string $slot_id Optional custom Google Ad Slot ID
 * @param array $options Additional options (class, min_height, etc.)
 * @return string HTML output
 */
function render_ad_slot($slot_type = 'horizontal', $slot_id = '', $options = []) {
    $adsense_enabled = get_setting('google_adsense_enabled', '1');
    if ($adsense_enabled != '1') {
        return '';
    }
    
    $client_id = get_setting('google_adsense_id', getenv('GOOGLE_ADSENSE_ID') ?: '');
    if (empty($client_id)) {
        return '';
    }

    $custom_class = isset($options['class']) ? ' ' . htmlspecialchars($options['class']) : '';
    $ad_format = 'auto';
    $ad_layout = '';
    $container_class = 'law-ad-horizontal';
    $min_h = '90px';

    switch ($slot_type) {
        case 'rectangle':
        case 'sidebar':
            $container_class = 'law-ad-rectangle';
            $ad_format = 'auto';
            $min_h = '250px';
            break;
        case 'in_content':
            $container_class = 'law-ad-incontent';
            $ad_format = 'fluid';
            $ad_layout = 'in-article';
            $min_h = '120px';
            break;
        case 'multiplex':
            $container_class = 'law-ad-multiplex';
            $ad_format = 'autorelaxed';
            $min_h = '280px';
            break;
        case 'horizontal':
        case 'leaderboard':
        default:
            $container_class = 'law-ad-horizontal';
            $ad_format = 'auto';
            $min_h = '90px';
            break;
    }

    $slot_attr = !empty($slot_id) ? ' data-ad-slot="' . htmlspecialchars($slot_id) . '"' : '';
    $layout_attr = !empty($ad_layout) ? ' data-ad-layout="' . htmlspecialchars($ad_layout) . '"' : '';

    ob_start();
    ?>
    <div class="law-ad-wrapper <?php echo $container_class . $custom_class; ?>" style="min-height: <?php echo $min_h; ?>;">
        <span class="law-ad-tag">ADVERTISEMENT</span>
        <ins class="adsbygoogle"
             style="display:block; width:100%; text-align:center;"
             data-ad-client="<?php echo htmlspecialchars($client_id); ?>"
             <?php echo $slot_attr; ?>
             data-ad-format="<?php echo $ad_format; ?>"
             <?php echo $layout_attr; ?>
             data-full-width-responsive="true"></ins>
        <script>
             (adsbygoogle = window.adsbygoogle || []).push({});
        </script>
    </div>
    <?php
    return ob_get_clean();
}

/**
 * Retrieve current Git commit hash or version
 */
function get_git_commit_hash() {
    static $hash = null;
    if ($hash !== null) return $hash;

    $head_file = __DIR__ . '/../.git/HEAD';
    if (file_exists($head_file)) {
        $head = trim(@file_get_contents($head_file));
        if (strpos($head, 'ref:') === 0) {
            $ref = trim(substr($head, 4));
            $ref_file = __DIR__ . '/../.git/' . $ref;
            if (file_exists($ref_file)) {
                $hash = substr(trim(@file_get_contents($ref_file)), 0, 7);
            }
        } elseif (!empty($head)) {
            $hash = substr($head, 0, 7);
        }
    }
    if (empty($hash)) {
        $hash = '3009270';
    }
    return $hash;
}
if (!defined('GIT_VERSION')) define('GIT_VERSION', 'v1.1.0');
if (!defined('GIT_COMMIT_HASH')) define('GIT_COMMIT_HASH', get_git_commit_hash());

/**
 * Ensure the dedicated companies_struck_off table exists.
 */
function init_struck_off_table() {
    global $con;
    if (!$con) return false;
    try {
        $sql = "CREATE TABLE IF NOT EXISTS `companies_struck_off` (
            `id` int NOT NULL AUTO_INCREMENT,
            `category` enum('INDIAN','LLP','FOREIGN') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'INDIAN',
            `cin` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
            `company_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
            `class` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT '',
            `company_type` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT '',
            `activity_code` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT '',
            `roc_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT '',
            `strike_off_date` date DEFAULT NULL,
            `registration_date` date DEFAULT NULL,
            `report_month` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
            `section_notice` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT 'Section 248',
            `reason` text COLLATE utf8mb4_unicode_ci,
            `status` varchar(25) COLLATE utf8mb4_unicode_ci DEFAULT 'STRUCK_OFF',
            `created_by` int DEFAULT '1',
            `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
            `updated_by` int DEFAULT '1',
            `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `unique_cin` (`cin`),
            KEY `idx_category` (`category`),
            KEY `idx_company_name` (`company_name`),
            KEY `idx_strike_off_date` (`strike_off_date`),
            KEY `idx_report_month` (`report_month`),
            KEY `idx_roc_name` (`roc_name`),
            KEY `idx_status` (`status`),
            FULLTEXT KEY `ft_company_name` (`company_name`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
        return (bool) @mysqli_query($con, $sql);
    } catch (Throwable $e) {
        return false;
    }
}
?>


