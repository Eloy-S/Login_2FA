<?php

class mod_db
{
	private $conexion; // Conexión PDO a la base de datos
	private $perpage = 5;
	private $total;
	private $pagecut_query;
	private $debug = false;

	public function __construct()
	{
		$sql_host = "localhost";
		$sql_name = "company_info_2fa";
		$sql_user = "app_2fa";
		$sql_pass = "ClaveSegura2026*"; // <-- Coloca aquí la contraseña de app_2fa

		$dsn = "mysql:host=$sql_host;dbname=$sql_name;charset=utf8mb4";
		try {
			$this->conexion = new PDO($dsn, $sql_user, $sql_pass);
			$this->conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
			$this->conexion->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_OBJ);
			if ($this->debug) {
				echo "Conexión exitosa a la base de datos<br>";
			}
		} catch (PDOException $e) {
			echo "Error de conexión: " . $e->getMessage();
			exit;
		}
	}

	public function getConexion(): PDO
	{
		return $this->conexion;
	}

	public function disconnect()
	{
		$this->conexion = null;
	}

	public function insert($tb_name, $cols, $val)
	{
		$cols = $cols ? "($cols)" : "";
		$sql = "INSERT INTO $tb_name $cols VALUES ($val)";

		try {
			$this->conexion->exec($sql);
		} catch (PDOException $e) {
			echo "Error al insertar: " . $e->getMessage();
		}
	}

	public function insertSeguro($tb_name, $data)
	{
		$columns = implode(", ", array_keys($data));
		$placeholders = ":" . implode(", :", array_keys($data));

		$sql = "INSERT INTO $tb_name ($columns) VALUES ($placeholders)";

		try {
			$stmt = $this->conexion->prepare($sql);

			foreach ($data as $key => $value) {
				$stmt->bindValue(":$key", $value);
			}

			$stmt->execute();
			return true;
		} catch (PDOException $e) {
			echo "Error en INSERT: " . $e->getMessage();
			return false;
		}
	}

	public function update($tb_name, $string, $astriction = "")
	{
		$sql = "UPDATE $tb_name SET $string";
		return $this->executeQuery($sql, $astriction);
	}

	public function del($tb_name, $astriction = "")
	{
		$sql = "DELETE FROM $tb_name";
		return $this->executeQuery($sql, $astriction);
	}

	public function query($string)
	{
		return $this->executeQuery($string);
	}

	public function log($Usuario)
	{
		try {
			$sql = "SELECT * FROM usuarios WHERE Usuario = :User LIMIT 1";
			$stmt = $this->conexion->prepare($sql);
			$stmt->bindParam(':User', $Usuario, PDO::PARAM_STR);
			$stmt->execute();

			return $stmt->fetchObject();
		} catch (PDOException $e) {
			echo "Error: " . $e->getMessage();
			return null;
		}
	}

	public function nums($string = "", $stmt = null)
	{
		if ($string) {
			$stmt = $this->query($string);
		}
		$this->total = $stmt ? $stmt->rowCount() : 0;
		return $this->total;
	}

	public function objects($string = "", $stmt = null)
	{
		if ($string) {
			$stmt = $this->query($string);
		}
		return $stmt ? $stmt->fetch(PDO::FETCH_OBJ) : null;
	}

	public function insert_id()
	{
		return $this->conexion->lastInsertId();
	}

	public function page_cut($string, $nowpage = 0)
	{
		$start = $nowpage ? ($nowpage - 1) * $this->perpage : 0;
		$this->pagecut_query = "$string LIMIT $start, $this->perpage";
		return $this->pagecut_query;
	}

	public function show_page_cut($string = "", $num = "", $url = "")
	{
		$nowpage = isset($_REQUEST['nowpage']) ? $_REQUEST['nowpage'] : 1;
		$this->total = $string ? $this->nums($string) : $num;
		$pages = ceil($this->total / $this->perpage);
		$pagecut = "";

		for ($i = 1; $i <= $pages; $i++) {
			if ($nowpage == $i) {
				$pagecut .= $i;
			} else {
				$pagecut .= "<a href='$url&nowpage=$i'><font color='336600' style='font-size:10pt'>$i</font></a>";
			}
		}

		return $pagecut;
	}

	private function executeQuery($sql, $astriction = "")
	{
		try {
			if ($astriction) {
				$sql .= " WHERE $astriction";
			}
			$stmt = $this->conexion->prepare($sql);
			$stmt->execute();
			if ($this->debug) {
				echo "Query ejecutada: $sql<br>";
			}
			return $stmt;
		} catch (PDOException $e) {
			echo "Error en la consulta: " . $e->getMessage();
			return null;
		}
	}
}
?>