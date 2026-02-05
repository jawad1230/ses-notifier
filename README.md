# AWS SES Notifier – Mise en place complète de l’infrastructure & test

Ce projet est un **PoC** démontrant une intégration **propre et production-ready** d’**AWS SES** avec **Symfony 7.4**, incluant :
- envoi d’emails asynchrone,
- isolation des erreurs par recipient,
- retry automatique,
- throttling compatible AWS SES.

Ce README se concentre volontairement sur :
- la **mise en place de l’infrastructure AWS**,
- la **configuration SES / IAM**,
- et **comment tester le projet**.

Le code métier n’est pas détaillé ici.

---

## Stack technique

- **PHP** : 8.2  
- **Symfony** : 7.4  
- **AWS SES**
- **Symfony Messenger**  
- **Doctrine Messenger Transport**  
- **SQLite** (utilisé dans un contexte de PoC)

---

## Étape 1 — La région AWS

Région utilisée :

eu-west-3 (Paris)

AWS SES est **région-dépendant**.  
Toutes les ressources (SES, identities, quotas) doivent être créées dans **la même région** que celle utilisée par le SDK.

---

## Étape 2 — Création de l’utilisateur ou rôle IAM

Vous pouvez créer une Rôle IAM, là dans un contexte de POC on a créé un **IAM User dédié**, utilisé uniquement pour l’envoi d’emails via SES.

- Pas d’accès à la console AWS  
- Accès programmatique uniquement  

Exemple :
ses-notifier-poc

---

## Étape 3 — Création de la policy IAM minimale

Créer une **policy custom** et l’attacher à l’utilisateur IAM.

```json
{
  "Version": "2012-10-17",
  "Statement": [
    {
      "Sid": "AllowSendEmailOnly",
      "Effect": "Allow",
      "Action": [
        "ses:SendEmail",
        "ses:SendRawEmail"
      ],
      "Resource": "*"
    }
  ]
}
```

Principe du **least privilege** :
aucun droit superflu, aucun accès admin.

---

## Étape 4 — Activation et configuration de AWS SES

### Objectif
Activer **AWS SES** dans la bonne région et comprendre son état initial (**Sandbox mode**).

---

### 4.1 Accéder à AWS SES

1. Se connecter à la **AWS Management Console**
2. En haut à droite, sélectionner la région : eu-west-3 (Paris)


⚠️ AWS SES est **strictement région-dépendant**.  
Toute la configuration doit être réalisée dans cette région, sinon l’envoi échouera côté application.

---

### 4.2 Ouvrir le service SES

1. Dans la barre de recherche AWS, taper `SES`
2. Ouvrir **Simple Email Service**

Vous arrivez sur le **SES Dashboard**.

---

### 4.3 Comprendre le Sandbox mode (comportement par défaut)

Par défaut, tout nouveau compte AWS SES est en **Sandbox mode**.

Cela implique :

- Envoi uniquement vers des adresses **vérifiées**
- Volumes très limités
- Pas d’envoi libre vers des utilisateurs finaux

C’est un comportement **normal et voulu par AWS**.

Pour un PoC :
- le Sandbox est suffisant
- la sortie du Sandbox sera faite plus tard, une fois la configuration validée

---

## Étape 5 — Création et validation d’une SES Domain Identity

### Objectif
Autoriser AWS SES à envoyer des emails **au nom de votre domaine**, avec **DKIM activé**.

---

### 5.1 Pourquoi une Domain Identity ?

AWS SES propose deux types d’identités :
- **Email identity** (ex : Gmail)
- **Domain identity** (recommandée)

La **Domain identity** est utilisée car :
- plus propre
- plus professionnelle
- compatible production
- support DKIM nativement
- aucune dépendance à Gmail

---

### 5.2 Accéder à la création d’identité

1. Dans le menu SES (à gauche), aller dans **Configuration**
2. Cliquer sur **Identities**
3. Cliquer sur **Create identity**

---

### 5.3 Paramétrer l’identité

Dans l’écran de création :

- **Identity type** → `Domain`
- **Domain** → exemple.com

(sans `http://`, sans `www`)

- **DKIM** → Enabled
- **MAIL FROM domain** → laisser vide
- **Use default MAIL FROM domain** → laisser sélectionné

Cliquer sur **Create identity**.

---

### 5.4 Récupération des DNS records

AWS affiche alors les **DNS records à ajouter** chez votre registrar (Namecheap, OVH, Cloudflare, etc.).

Vous obtenez exactement :

- **1 record TXT**
  - utilisé pour la **vérification du domaine**
- **3 records CNAME**
  - utilisés pour la **signature DKIM**

Ne pas modifier les valeurs fournies par AWS.

---

### 5.5 Ajouter les DNS records chez le registrar

Chez votre DNS provider :

1. Ouvrir la gestion DNS du domaine
2. Ajouter **exactement** les records fournis par AWS :
   - Type
   - Host
   - Value
   - TTL → `Automatic` recommandé

Exemples :
- TXT → `_dmarc.exemple.com`
- CNAME → `xxxx._domainkey.exemple.com`

Le registrar ajoute généralement automatiquement le nom de domaine.
Tous les records doivent t'être copier sans '.exemple.com' <- votre nom de domaine

---

### 5.6 Attendre la validation AWS

Retourner dans :
- **AWS SES → Identities → exemple.com**

Observer les statuts :

- **Identity status** → `Pending` → puis `Verified`
- **DKIM status** → `Pending` → puis `Verified`

Délais habituels :
- 5 à 15 minutes
- parfois jusqu’à 1 heure (propagation DNS)

Aucune action manuelle n’est requise pendant l’attente.

---

### 5.7 Résultat final attendu

Lorsque les deux statuts sont **Verified** :

- AWS SES est autorisé à envoyer des emails pour le domaine
- DKIM est actif
- la délivrabilité est améliorée

Vous pouvez désormais utiliser comme expéditeur : no-reply@exemple.com

Aucune boîte mail réelle n’est nécessaire.  
AWS SES signe le **domaine**, pas la boîte.

---

### Ce que cette configuration garantit

- AWS SES activé correctement
- Domain identity valide
- DKIM opérationnel
- Base saine pour sortir du Sandbox
- Configuration compatible **PoC et production**

---

## Étape 6 — Configuration de l’application Symfony

Dans `.env.local` (non versionné) :

```
AWS_REGION=eu-west-3
AWS_ACCESS_KEY_ID=AKIAxxxxxxxx
AWS_SECRET_ACCESS_KEY=xxxxxxxx
AWS_SES_SENDER=no-reply@exemple.com

MESSENGER_TRANSPORT_DSN=doctrine://default?queue_name=async
DATABASE_URL=sqlite:///%kernel.project_dir%/var/messenger.db
```

---

## Étape 7 — Mise en place de Messenger (async)

Créer la table Messenger :

php bin/console messenger:setup-transports

Lancer le worker :

php bin/console messenger:consume async --sleep=1 --limit=10

---

## Étape 8 — Tester le projet

### Commande synchrone

php bin/console app:send-test-email

### Commande asynchrone (batch)

php bin/console app:send-test-email-async

Exemple de recipients, dans le cas ou c'est une sandbox, il va falloir vérifier les addresses mail de test :
- developer_1@gmail.com
- developer_1@gmail.com

Les emails sont envoyés de manière asynchrone, avec isolation complète des erreurs.

---

## Conclusion

Ce projet est un **exemple de test** montrant :
- une configuration AWS SES propre,
- une sécurité IAM minimale,
- un envoi d’emails robuste et asynchrone,
- une architecture compatible PoC et production.

Pour tester :
1. Lancer le worker Messenger
2. Exécuter l’une des commandes de test
3. Vérifier la réception des emails
