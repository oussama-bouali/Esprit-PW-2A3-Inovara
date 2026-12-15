-- Equipment work assignments. This migration adds a new table and preserves existing rows.
CREATE TABLE IF NOT EXISTS equipment_tasks (
  id INT AUTO_INCREMENT PRIMARY KEY,
  equipment_id INT NOT NULL,
  created_by INT NULL,
  assigned_to INT NOT NULL,
  title VARCHAR(120) NOT NULL,
  description VARCHAR(1000) NOT NULL DEFAULT '',
  due_date DATE NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'À faire',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_equipment_tasks_equipment_status (equipment_id, status, due_date),
  INDEX idx_equipment_tasks_assignee_status (assigned_to, status, due_date),
  CONSTRAINT fk_equipment_tasks_equipment
    FOREIGN KEY (equipment_id) REFERENCES equipements(id) ON DELETE RESTRICT,
  CONSTRAINT fk_equipment_tasks_creator
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_equipment_tasks_assignee
    FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
