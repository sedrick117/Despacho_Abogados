"""
Database Connection Module for Despacho de Abogados

This module provides utilities for connecting to the MySQL database
using pymysql. It's designed to be used with environment variables
for configuration.

Configuration via .env file:
    DB_HOST=localhost
    DB_PORT=3306
    DB_USER=root
    DB_PASS=your_password
    DB_NAME=Despacho
"""

import os
import pymysql
from pymysql.cursors import DictCursor
from dotenv import load_dotenv

# Load environment variables from .env file
load_dotenv()


def get_connection():
    """
    Establishes and returns a MySQL database connection.
    
    Returns:
        pymysql.Connection: Database connection object using DictCursor
        
    Raises:
        pymysql.MySQLError: If connection fails
        
    Environment variables (from .env):
        - DB_HOST: Database server host (default: localhost)
        - DB_PORT: Database server port (default: 3306)
        - DB_USER: Database user (default: root)
        - DB_PASS: Database password (default: empty)
        - DB_NAME: Database name (default: Despacho)
    """
    try:
        connection = pymysql.connect(
            host=os.getenv("DB_HOST", "localhost"),
            port=int(os.getenv("DB_PORT", "3306")),
            user=os.getenv("DB_USER", "root"),
            password=os.getenv("DB_PASS", ""),
            database=os.getenv("DB_NAME", "Despacho"),
            charset="utf8mb4",
            cursorclass=DictCursor,
            autocommit=True,
            connect_timeout=5
        )
        print(f"[DB] Conexión exitosa a {os.getenv('DB_NAME', 'Despacho')}")
        return connection
    except pymysql.Error as e:
        print(f"[DB ERROR] No se pudo conectar: {e}")
        raise


def close_connection(connection):
    """
    Safely closes a database connection.
    
    Args:
        connection (pymysql.Connection): Connection object to close
    """
    if connection:
        try:
            connection.close()
            print("[DB] Conexión cerrada")
        except pymysql.Error as e:
            print(f"[DB ERROR] Error al cerrar conexión: {e}")


# Backward compatibility - keep old function name

get_conn = get_connection

# --- SALDO FICTICIO ---
def get_saldo(user_id):
    """
    Obtiene el saldo actual de un usuario.
    """
    conn = get_connection()
    try:
        with conn.cursor() as cursor:
            cursor.execute("SELECT saldo FROM usuarios WHERE id_usuario = %s", (user_id,))
            result = cursor.fetchone()
            return result['saldo'] if result else None
    finally:
        close_connection(conn)

def set_saldo(user_id, nuevo_saldo):
    """
    Actualiza el saldo de un usuario.
    """
    conn = get_connection()
    try:
        with conn.cursor() as cursor:
            cursor.execute("UPDATE usuarios SET saldo = %s WHERE id_usuario = %s", (nuevo_saldo, user_id))
            conn.commit()
    finally:
        close_connection(conn)

def descontar_saldo(user_id, cantidad):
    """
    Descuenta saldo si hay suficiente, retorna True si fue exitoso.
    """
    conn = get_connection()
    try:
        with conn.cursor() as cursor:
            cursor.execute("SELECT saldo FROM usuarios WHERE id_usuario = %s FOR UPDATE", (user_id,))
            result = cursor.fetchone()
            if result and result['saldo'] >= cantidad:
                nuevo_saldo = result['saldo'] - cantidad
                cursor.execute("UPDATE usuarios SET saldo = %s WHERE id_usuario = %s", (nuevo_saldo, user_id))
                conn.commit()
                return True
            else:
                return False
    finally:
        close_connection(conn)

def regresar_saldo(user_id, cantidad):
    """
    Regresa saldo al usuario (por cancelación).
    """
    conn = get_connection()
    try:
        with conn.cursor() as cursor:
            cursor.execute("UPDATE usuarios SET saldo = saldo + %s WHERE id_usuario = %s", (cantidad, user_id))
            conn.commit()
    finally:
        close_connection(conn)
