@echo off
rem Demarre n8n sur ce PC uniquement (127.0.0.1:5678). Laissez la fenetre ouverte.
set N8N_LISTEN_ADDRESS=127.0.0.1
set N8N_DIAGNOSTICS_ENABLED=false
n8n start
