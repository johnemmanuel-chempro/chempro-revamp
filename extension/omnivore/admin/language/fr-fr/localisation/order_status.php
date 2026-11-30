<?php
// En-tête
$_['heading_title']    = 'Statuts de commande Omnivore';

// Texte
$_['text_success']     = 'Succès : vous avez modifié les statuts de commande Omnivore !';
$_['text_list']        = 'Liste des statuts de commande Omnivore';
$_['text_add']         = 'Ajouter un statut de commande Omnivore';
$_['text_edit']        = 'Modifier un statut de commande Omnivore';

// Colonne
$_['column_name']      = 'Nom du statut';
$_['column_code']      = 'Code API';
$_['column_sort_order'] = 'Ordre de tri';
$_['column_action']    = 'Action';

// Entrée
$_['entry_name']       = 'Nom du statut';
$_['entry_code']       = 'Code API';
$_['entry_sort_order'] = 'Ordre de tri';

// Aide
$_['help_code']        = 'Facultatif. Valeur envoyée à l’API Omnivore (ex. pending-shipped). Laissez vide pour mettre à jour uniquement le statut local — il ne sera pas poussé vers Omnivore. Utilisez des lettres minuscules, des chiffres et des tirets.';
$_['text_code_local']  = 'Local uniquement';
$_['help_code_internal'] = 'Ce statut est réservé au personnel. Il n’est pas envoyé à Omnivore.';

// Erreur
$_['error_permission'] = 'Attention : vous n’avez pas la permission de modifier les statuts de commande Omnivore !';
$_['error_name']       = 'Le nom du statut doit contenir entre 3 et 64 caractères !';
$_['error_code']       = 'Le code API doit être vide, ou contenir 1 à 64 caractères : lettres minuscules, chiffres et tirets (ex. pending-shipped).';
$_['error_code_exists'] = 'Attention : ce code API est déjà attribué à un autre statut de commande Omnivore !';
$_['error_order']      = 'Attention : ce statut ne peut pas être supprimé car il est actuellement assigné à %s commande(s) ou ligne(s) d’historique Omnivore !';
