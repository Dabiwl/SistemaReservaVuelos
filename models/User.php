<?php
class User {
    private $conn;
    private $table_name = "usuarios";

    public $id;
    public $email;
    public $password;
    public $nombre;
    public $apellido;
    public $telefono;
    public $fecha_nacimiento;
    public $tipo_documento;
    public $numero_documento;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function register() {
        // Verificar si el email ya existe
        $query = "SELECT id FROM " . $this->table_name . " WHERE email = :email";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":email", $this->email);
        $stmt->execute();

        if($stmt->rowCount() > 0) {
            return false; // Email ya existe
        }

        // Hash de la contraseña
        $password_hash = password_hash($this->password, PASSWORD_BCRYPT);

        // Insertar usuario
        $query = "INSERT INTO " . $this->table_name . "
                  SET email=:email, password_hash=:password_hash, nombre=:nombre,
                      apellido=:apellido, telefono=:telefono, fecha_nacimiento=:fecha_nacimiento,
                      tipo_documento=:tipo_documento, numero_documento=:numero_documento";

        $stmt = $this->conn->prepare($query);

        // Sanitizar datos
        $this->email = htmlspecialchars(strip_tags($this->email));
        $this->nombre = htmlspecialchars(strip_tags($this->nombre));
        $this->apellido = htmlspecialchars(strip_tags($this->apellido));

        // Bind parameters
        $stmt->bindParam(":email", $this->email);
        $stmt->bindParam(":password_hash", $password_hash);
        $stmt->bindParam(":nombre", $this->nombre);
        $stmt->bindParam(":apellido", $this->apellido);
        $stmt->bindParam(":telefono", $this->telefono);
        $stmt->bindParam(":fecha_nacimiento", $this->fecha_nacimiento);
        $stmt->bindParam(":tipo_documento", $this->tipo_documento);
        $stmt->bindParam(":numero_documento", $this->numero_documento);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    public function login() {
        $query = "SELECT id, password_hash, nombre, apellido 
                  FROM " . $this->table_name . " 
                  WHERE email = :email AND activo = 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":email", $this->email);
        $stmt->execute();

        if($stmt->rowCount() == 1) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Verificar contraseña
            if(password_verify($this->password, $row['password_hash'])) {
                // Actualizar último login
                $this->updateLastLogin($row['id']);
                
                return $row;
            }
        }
        return false;
    }

    private function updateLastLogin($user_id) {
        $query = "UPDATE " . $this->table_name . " 
                  SET ultimo_login = NOW() 
                  WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $user_id);
        $stmt->execute();
    }
}
?>