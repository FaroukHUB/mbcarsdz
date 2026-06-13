<?php
// =============================================================
//  Configuration globale du site MB CARS DZ
// =============================================================

// -------------------------------------------------------------
//  Envoi des emails (formulaires de contact / réservation)
// -------------------------------------------------------------
//   false = AUCUN email n'est envoyé par le serveur.
//           Les clients sont redirigés vers WhatsApp.
//           (mode actuel demandé : on traite les demandes
//            uniquement via WhatsApp / réseaux sociaux)
//
//   true  = réactive l'envoi des emails par le serveur.
//
//  Pour réactiver les emails plus tard : passez la valeur à true.
define('EMAILS_ENABLED', false);

// -------------------------------------------------------------
//  Numéro WhatsApp principal (format international, sans le +)
// -------------------------------------------------------------
define('WHATSAPP_NUMBER', '213656697788');
