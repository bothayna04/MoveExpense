# Système de Messagerie

Ce système permet la communication entre :
- **Employé ↔ Manager** : Les employés peuvent communiquer avec leur manager assigné
- **Manager ↔ Admin** : Les managers peuvent communiquer avec les administrateurs

## Installation

### 1. Créer la table dans la base de données

Exécutez le script SQL suivant dans votre base de données :

```sql
-- Table pour stocker les messages entre utilisateurs
CREATE TABLE IF NOT EXISTS `messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `expediteur_id` int(11) NOT NULL,
  `destinataire_id` int(11) NOT NULL,
  `sujet` varchar(255) DEFAULT NULL,
  `message` text NOT NULL,
  `lu` tinyint(1) DEFAULT 0,
  `date_envoi` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `date_lecture` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_expediteur` (`expediteur_id`),
  KEY `idx_destinataire` (`destinataire_id`),
  KEY `idx_lu` (`lu`),
  KEY `idx_date_envoi` (`date_envoi`),
  CONSTRAINT `fk_messages_expediteur` FOREIGN KEY (`expediteur_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_messages_destinataire` FOREIGN KEY (`destinataire_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

Ou importez le fichier `database/messages_table.sql` dans votre base de données.

## Fonctionnalités

### Pour les Employés
- Envoyer des messages à leur manager
- Recevoir des messages de leur manager
- Voir toutes leurs conversations
- Badge indiquant le nombre de messages non lus

### Pour les Managers
- Envoyer des messages à leurs employés
- Recevoir des messages de leurs employés
- Envoyer des messages aux administrateurs
- Recevoir des messages des administrateurs
- Voir toutes leurs conversations
- Badge indiquant le nombre de messages non lus

### Pour les Administrateurs
- Envoyer des messages à tous les managers
- Recevoir des messages des managers
- Voir toutes leurs conversations
- Badge indiquant le nombre de messages non lus

## Pages disponibles

- `/messagerie/conversations.php` - Liste de toutes les conversations
- `/messagerie/nouveau-message.php` - Créer un nouveau message
- `/messagerie/conversation.php?id=X` - Voir une conversation avec un utilisateur

## API AJAX

L'API est disponible à `/includes/messagerie_api.php` avec les actions suivantes :

- `count` - Compter les messages non lus
- `conversations` - Récupérer toutes les conversations
- `messages?user_id=X` - Récupérer les messages d'une conversation
- `send` - Envoyer un message (POST)

## Permissions

Les règles de permission sont automatiquement appliquées :
- Un employé ne peut envoyer des messages qu'à son manager assigné
- Un manager peut envoyer des messages à ses employés et aux admins
- Un admin peut envoyer des messages à tous les managers

