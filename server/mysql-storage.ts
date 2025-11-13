import { type User, type InsertUser, type Document, type InsertDocument, type Settings, type InsertSettings } from "@shared/schema";
import mysql from "mysql2/promise";

export class MySQLStorage {
  private pool: mysql.Pool;

  constructor() {
    // MySQL Connection Pool
    this.pool = mysql.createPool({
      host: process.env.MYSQL_HOST || 'localhost',
      port: parseInt(process.env.MYSQL_PORT || '3306'),
      user: process.env.MYSQL_USER || 'root',
      password: process.env.MYSQL_PASSWORD || '',
      database: process.env.MYSQL_DATABASE || 'reqgen_db',
      waitForConnections: true,
      connectionLimit: 10,
      queueLimit: 0,
    });

    this.initializeTables();
  }

  private async initializeTables() {
    try {
      const connection = await this.pool.getConnection();
      
      // Create users table
      await connection.query(`
        CREATE TABLE IF NOT EXISTS users (
          id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
          username VARCHAR(255) NOT NULL UNIQUE,
          email VARCHAR(255) NOT NULL UNIQUE,
          password TEXT NOT NULL,
          role VARCHAR(50) NOT NULL,
          name TEXT NOT NULL
        )
      `);

      // Create documents table
      await connection.query(`
        CREATE TABLE IF NOT EXISTS documents (
          id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
          name TEXT NOT NULL,
          type TEXT NOT NULL,
          content TEXT NOT NULL,
          original_note TEXT NOT NULL,
          refined_note TEXT,
          company_name TEXT,
          project_name TEXT,
          created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
      `);

      // Create settings table
      await connection.query(`
        CREATE TABLE IF NOT EXISTS settings (
          id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
          company_name TEXT NOT NULL DEFAULT '',
          address TEXT NOT NULL DEFAULT '',
          phone TEXT NOT NULL DEFAULT '',
          email TEXT NOT NULL DEFAULT '',
          api_key TEXT NOT NULL DEFAULT '',
          logo TEXT NOT NULL DEFAULT '',
          updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )
      `);

      // Insert default settings if not exists
      await connection.query(`
        INSERT INTO settings (id, company_name, address, phone, email, api_key, logo)
        SELECT UUID(), '', '', '', '', '', ''
        WHERE NOT EXISTS (SELECT 1 FROM settings LIMIT 1)
      `);

      connection.release();
      console.log('✅ MySQL tables initialized successfully');
    } catch (error) {
      console.error('❌ MySQL table initialization failed:', error);
    }
  }

  async getUser(id: string): Promise<User | undefined> {
    const [rows] = await this.pool.query<any[]>(
      'SELECT * FROM users WHERE id = ?',
      [id]
    );
    return rows[0];
  }

  async getUserByUsername(username: string): Promise<User | undefined> {
    const [rows] = await this.pool.query<any[]>(
      'SELECT * FROM users WHERE username = ?',
      [username]
    );
    return rows[0];
  }

  async getUserByEmail(email: string): Promise<User | undefined> {
    const [rows] = await this.pool.query<any[]>(
      'SELECT * FROM users WHERE email = ?',
      [email]
    );
    return rows[0];
  }

  async createUser(user: InsertUser): Promise<User> {
    const id = crypto.randomUUID();
    await this.pool.query(
      'INSERT INTO users (id, username, email, password, role, name) VALUES (?, ?, ?, ?, ?, ?)',
      [id, user.username, user.email, user.password, user.role, user.name]
    );
    return { id, ...user };
  }

  async login(email: string, password: string, role: string): Promise<User | null> {
    const [rows] = await this.pool.query<any[]>(
      'SELECT * FROM users WHERE email = ? AND password = ? AND role = ?',
      [email, password, role]
    );
    return rows.length > 0 ? rows[0] : null;
  }

  async createDocument(document: InsertDocument): Promise<Document> {
    const id = crypto.randomUUID();
    const createdAt = new Date();
    
    await this.pool.query(
      `INSERT INTO documents 
       (id, name, type, content, original_note, refined_note, company_name, project_name, created_at) 
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)`,
      [
        id,
        document.name,
        document.type,
        document.content,
        document.originalNote,
        document.refinedNote || null,
        document.companyName || null,
        document.projectName || null,
        createdAt,
      ]
    );

    return {
      id,
      name: document.name,
      type: document.type,
      content: document.content,
      originalNote: document.originalNote,
      refinedNote: document.refinedNote || null,
      companyName: document.companyName || null,
      projectName: document.projectName || null,
      createdAt,
    };
  }

  async getDocument(id: string): Promise<Document | undefined> {
    const [rows] = await this.pool.query<any[]>(
      'SELECT * FROM documents WHERE id = ?',
      [id]
    );
    
    if (rows.length === 0) return undefined;
    
    const row = rows[0];
    return {
      id: row.id,
      name: row.name,
      type: row.type,
      content: row.content,
      originalNote: row.original_note,
      refinedNote: row.refined_note,
      companyName: row.company_name,
      projectName: row.project_name,
      createdAt: new Date(row.created_at),
    };
  }

  async getAllDocuments(): Promise<Document[]> {
    const [rows] = await this.pool.query<any[]>(
      'SELECT * FROM documents ORDER BY created_at DESC'
    );
    
    return rows.map(row => ({
      id: row.id,
      name: row.name,
      type: row.type,
      content: row.content,
      originalNote: row.original_note,
      refinedNote: row.refined_note,
      companyName: row.company_name,
      projectName: row.project_name,
      createdAt: new Date(row.created_at),
    }));
  }

  async updateDocument(id: string, updates: Partial<InsertDocument>): Promise<Document | undefined> {
    const fields: string[] = [];
    const values: any[] = [];

    if (updates.name !== undefined) {
      fields.push('name = ?');
      values.push(updates.name);
    }
    if (updates.type !== undefined) {
      fields.push('type = ?');
      values.push(updates.type);
    }
    if (updates.content !== undefined) {
      fields.push('content = ?');
      values.push(updates.content);
    }
    if (updates.originalNote !== undefined) {
      fields.push('original_note = ?');
      values.push(updates.originalNote);
    }
    if (updates.refinedNote !== undefined) {
      fields.push('refined_note = ?');
      values.push(updates.refinedNote);
    }
    if (updates.companyName !== undefined) {
      fields.push('company_name = ?');
      values.push(updates.companyName);
    }
    if (updates.projectName !== undefined) {
      fields.push('project_name = ?');
      values.push(updates.projectName);
    }

    if (fields.length === 0) {
      return this.getDocument(id);
    }

    values.push(id);
    await this.pool.query(
      `UPDATE documents SET ${fields.join(', ')} WHERE id = ?`,
      values
    );

    return this.getDocument(id);
  }

  async deleteDocument(id: string): Promise<boolean> {
    const [result] = await this.pool.query<any>(
      'DELETE FROM documents WHERE id = ?',
      [id]
    );
    return result.affectedRows > 0;
  }

  async getSettings(): Promise<Settings> {
    const [rows] = await this.pool.query<any[]>(
      'SELECT * FROM settings LIMIT 1'
    );
    
    if (rows.length === 0) {
      // Create default settings if none exist
      const id = crypto.randomUUID();
      const updatedAt = new Date();
      await this.pool.query(
        `INSERT INTO settings (id, company_name, address, phone, email, api_key, logo, updated_at) 
         VALUES (?, '', '', '', '', '', '', ?)`,
        [id, updatedAt]
      );
      
      return {
        id,
        companyName: '',
        address: '',
        phone: '',
        email: '',
        apiKey: '',
        logo: '',
        updatedAt,
      };
    }
    
    const row = rows[0];
    return {
      id: row.id,
      companyName: row.company_name || '',
      address: row.address || '',
      phone: row.phone || '',
      email: row.email || '',
      apiKey: row.api_key || '',
      logo: row.logo || '',
      updatedAt: new Date(row.updated_at),
    };
  }

  async updateSettings(settings: InsertSettings): Promise<Settings> {
    const updatedAt = new Date();
    
    await this.pool.query(
      `UPDATE settings SET 
       company_name = ?,
       address = ?,
       phone = ?,
       email = ?,
       api_key = ?,
       logo = ?,
       updated_at = ?
       WHERE id = (SELECT id FROM settings LIMIT 1)`,
      [
        settings.companyName || '',
        settings.address || '',
        settings.phone || '',
        settings.email || '',
        settings.apiKey || '',
        settings.logo || '',
        updatedAt,
      ]
    );

    return this.getSettings();
  }

  async close() {
    await this.pool.end();
  }
}
