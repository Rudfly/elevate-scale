# Elevate Scale - Recruiting Funnel System

## Implementierungsplan

### Übersicht

Ein Multi-Client Recruiting Funnel System als WordPress-Plugin mit:
- Mehrstufige Bewerber-Funnels mit Qualifizierungsfragen
- Scoring-Engine zur Lead-Bewertung
- Separates Kunden-Dashboard mit eigenem Login-System
- Lead-Routing nach Kampagne/Position/Region
- Server-Side Tracking (Meta CAPI, Google Ads)
- E-Mail-Benachrichtigungen
- Reporting & Analytics

---

## Empfehlungen für offene Punkte

### Funnel-Seiten
**Empfehlung: Standalone Landing Pages** (wie Bizzeee)
- Eigenständige, schnelle Seiten ohne WordPress-Theme-Overhead
- Optimiert für Conversion (keine Ablenkung)
- Einfach A/B-testbar
- Mobile-First Design

### Tracking
**Empfehlung: Server-Side Tracking (Conversions API)**
- Meta CAPI für Facebook/Instagram Kampagnen
- Google Ads Conversion Tracking
- Server-seitig = kein Ad-Blocker Problem
- Bessere Datenqualität für Optimierung

### E-Mail
**Empfehlung: WordPress SMTP + Templates**
- Nutzt bestehende SMTP-Konfiguration
- HTML-Templates für professionelle E-Mails
- Fallback auf wp_mail()

---

## Datenbank-Schema

### `es_clients` (Mandanten/Kunden)
| Spalte | Typ | Beschreibung |
|--------|-----|--------------|
| id | BIGINT PK | Auto-Increment |
| company_name | VARCHAR(255) | Firmenname |
| contact_name | VARCHAR(255) | Ansprechpartner |
| email | VARCHAR(255) | E-Mail |
| phone | VARCHAR(50) | Telefon |
| password_hash | VARCHAR(255) | Login-Passwort (bcrypt) |
| login_token | VARCHAR(64) | Remember-Me Token |
| logo_url | VARCHAR(500) | Firmenlogo |
| settings | TEXT | JSON: Einstellungen |
| status | ENUM | active, inactive, suspended |
| created_at | DATETIME | Erstellt |
| updated_at | DATETIME | Aktualisiert |

### `es_funnels` (Bewerbungsfunnels)
| Spalte | Typ | Beschreibung |
|--------|-----|--------------|
| id | BIGINT PK | Auto-Increment |
| client_id | BIGINT FK | Mandant |
| slug | VARCHAR(100) UNIQUE | URL-Slug |
| name | VARCHAR(255) | Funnel-Name |
| position | VARCHAR(255) | Stellenbezeichnung |
| location | VARCHAR(255) | Standort/Region |
| description | TEXT | Stellenbeschreibung |
| steps | TEXT | JSON: Funnel-Schritte |
| scoring_rules | TEXT | JSON: Scoring-Regeln |
| design | TEXT | JSON: Design-Einstellungen |
| tracking | TEXT | JSON: Pixel-IDs |
| thank_you_url | VARCHAR(500) | Redirect nach Abschluss |
| status | ENUM | active, paused, archived |
| view_count | BIGINT | Aufrufe |
| created_at | DATETIME | Erstellt |
| updated_at | DATETIME | Aktualisiert |

### `es_leads` (Bewerber/Leads)
| Spalte | Typ | Beschreibung |
|--------|-----|--------------|
| id | BIGINT PK | Auto-Increment |
| funnel_id | BIGINT FK | Funnel |
| client_id | BIGINT FK | Mandant (denormalisiert) |
| lead_number | VARCHAR(20) | z.B. "ES-A1B2C3" |
| first_name | VARCHAR(100) | Vorname |
| last_name | VARCHAR(100) | Nachname |
| email | VARCHAR(255) | E-Mail |
| phone | VARCHAR(50) | Telefon |
| answers | TEXT | JSON: Antworten auf Fragen |
| score | INT | Berechneter Score (0-100) |
| score_breakdown | TEXT | JSON: Score-Details |
| qualification | ENUM | hot, warm, cold, disqualified |
| status | ENUM | new, contacted, interview, hired, rejected |
| source | VARCHAR(100) | Traffic-Quelle |
| utm_source | VARCHAR(100) | UTM Source |
| utm_medium | VARCHAR(100) | UTM Medium |
| utm_campaign | VARCHAR(100) | UTM Campaign |
| utm_content | VARCHAR(100) | UTM Content |
| ip_hash | VARCHAR(64) | Gehashte IP |
| user_agent | VARCHAR(500) | Browser |
| notes | TEXT | Notizen |
| contacted_at | DATETIME | Kontaktiert am |
| created_at | DATETIME | Erstellt |
| updated_at | DATETIME | Aktualisiert |

### `es_funnel_questions` (Funnel-Fragen)
| Spalte | Typ | Beschreibung |
|--------|-----|--------------|
| id | BIGINT PK | Auto-Increment |
| funnel_id | BIGINT FK | Funnel |
| step | INT | Schritt-Nummer |
| question_type | ENUM | single_choice, multiple_choice, text, number, date, file |
| question_text | VARCHAR(500) | Fragetext |
| options | TEXT | JSON: Antwortoptionen |
| scoring | TEXT | JSON: Punkte pro Antwort |
| is_required | TINYINT(1) | Pflichtfeld |
| is_disqualifier | TINYINT(1) | Disqualifiziert bei falscher Antwort |
| sort_order | INT | Sortierung |

### `es_tracking_events` (Analytics)
| Spalte | Typ | Beschreibung |
|--------|-----|--------------|
| id | BIGINT PK | Auto-Increment |
| funnel_id | BIGINT FK | Funnel |
| lead_id | BIGINT FK | Lead (optional) |
| event_type | ENUM | page_view, step_complete, form_submit, conversion |
| step | INT | Funnel-Schritt |
| source | VARCHAR(100) | Traffic-Quelle |
| utm_params | TEXT | JSON: UTM Parameter |
| ip_hash | VARCHAR(64) | Gehashte IP |
| created_at | DATETIME | Zeitstempel |

### `es_client_sessions` (Login-Sessions)
| Spalte | Typ | Beschreibung |
|--------|-----|--------------|
| id | BIGINT PK | Auto-Increment |
| client_id | BIGINT FK | Mandant |
| session_token | VARCHAR(64) | Session-Token |
| ip_address | VARCHAR(45) | IP-Adresse |
| user_agent | VARCHAR(500) | Browser |
| expires_at | DATETIME | Ablauf |
| created_at | DATETIME | Erstellt |

---

## URL-Routing

### Public (Funnels)
- `/jobs/{slug}` - Funnel Landing Page
- `/jobs/{slug}/step/{n}` - Funnel Schritt N
- `/jobs/{slug}/danke` - Thank You Page
- `/jobs/api/submit` - AJAX Lead Submit

### Client Dashboard
- `/elevate/login` - Kunden-Login
- `/elevate/dashboard` - Dashboard Übersicht
- `/elevate/leads` - Lead-Liste
- `/elevate/leads/{id}` - Lead-Details
- `/elevate/funnels` - Funnel-Verwaltung
- `/elevate/funnels/{id}` - Funnel bearbeiten
- `/elevate/analytics` - Reports
- `/elevate/settings` - Einstellungen
- `/elevate/logout` - Logout

### Admin
- WP Admin > Elevate Scale > Mandanten
- WP Admin > Elevate Scale > Alle Leads
- WP Admin > Elevate Scale > Alle Funnels
- WP Admin > Elevate Scale > Einstellungen

---

## Dateistruktur

```
elevate-scale/
├── elevate-scale.php              # Haupt-Plugin-Datei
├── includes/
│   ├── class-database.php         # DB-Schema & Migrations
│   ├── class-client-repository.php
│   ├── class-client-service.php
│   ├── class-funnel-repository.php
│   ├── class-funnel-service.php
│   ├── class-lead-repository.php
│   ├── class-lead-service.php
│   ├── class-scoring-engine.php   # Lead-Bewertung
│   ├── class-tracking-service.php # Meta/Google CAPI
│   └── class-email-service.php    # E-Mail-Versand
├── public/
│   ├── class-public-controller.php
│   ├── views/
│   │   ├── funnel-landing.php     # Funnel Start
│   │   ├── funnel-step.php        # Funnel Schritt
│   │   ├── funnel-thankyou.php    # Danke-Seite
│   │   └── partials/
│   │       ├── question-single.php
│   │       ├── question-multiple.php
│   │       └── question-text.php
│   ├── css/
│   │   └── funnel.css
│   └── js/
│       └── funnel.js
├── dashboard/
│   ├── class-dashboard-controller.php
│   ├── class-auth-handler.php     # Login/Logout
│   ├── views/
│   │   ├── login.php
│   │   ├── dashboard.php
│   │   ├── leads-list.php
│   │   ├── lead-detail.php
│   │   ├── funnels-list.php
│   │   ├── funnel-edit.php
│   │   ├── analytics.php
│   │   └── settings.php
│   ├── css/
│   │   └── dashboard.css
│   └── js/
│       └── dashboard.js
├── admin/
│   ├── class-admin-controller.php
│   ├── views/
│   │   ├── clients-list.php
│   │   ├── client-edit.php
│   │   ├── all-leads.php
│   │   ├── all-funnels.php
│   │   └── settings.php
│   └── css/
│       └── admin.css
└── templates/
    └── emails/
        ├── new-lead.html
        ├── lead-qualified.html
        └── welcome-client.html
```

---

## Scoring-Engine

### Beispiel-Konfiguration
```json
{
  "max_score": 100,
  "qualification_thresholds": {
    "hot": 80,
    "warm": 50,
    "cold": 20
  },
  "rules": [
    {
      "question_id": 1,
      "type": "exact_match",
      "scores": {
        "Ja": 20,
        "Nein": 0
      }
    },
    {
      "question_id": 2,
      "type": "range",
      "field": "experience_years",
      "ranges": [
        { "min": 0, "max": 1, "score": 5 },
        { "min": 2, "max": 5, "score": 15 },
        { "min": 6, "max": 99, "score": 25 }
      ]
    },
    {
      "question_id": 3,
      "type": "disqualifier",
      "condition": "equals",
      "value": "Nein",
      "action": "disqualify"
    }
  ]
}
```

---

## Tracking-Integration

### Meta Conversions API
```php
// Server-seitiges Event senden
$tracking->send_meta_event([
    'event_name' => 'Lead',
    'event_time' => time(),
    'user_data' => [
        'em' => hash('sha256', $email),
        'ph' => hash('sha256', $phone),
    ],
    'custom_data' => [
        'lead_id' => $lead_id,
        'funnel_name' => $funnel_name,
        'score' => $score
    ]
]);
```

### Google Ads Conversion
```php
// Offline Conversion Upload
$tracking->send_google_conversion([
    'conversion_action' => 'customers/123/conversionActions/456',
    'gclid' => $gclid,
    'conversion_date_time' => date('Y-m-d H:i:sP'),
    'conversion_value' => $lead_value
]);
```

---

## Implementierungsreihenfolge

1. **Plugin-Grundstruktur** - elevate-scale.php mit Autoloader
2. **Datenbank** - Tabellen erstellen
3. **Client-System** - Repository, Service, Auth
4. **Funnel-System** - Repository, Service
5. **Lead-System** - Repository, Service, Scoring
6. **Public Controller** - Funnel-Anzeige
7. **Dashboard Controller** - Kunden-Login & Views
8. **Admin Controller** - WP Admin Integration
9. **Tracking** - Meta/Google CAPI
10. **E-Mail** - Benachrichtigungen

---

## Verifikation

1. [ ] Mandant kann sich einloggen
2. [ ] Mandant sieht nur eigene Leads
3. [ ] Funnel wird unter /jobs/{slug} angezeigt
4. [ ] Mehrstufiger Funnel funktioniert
5. [ ] Lead wird mit Score gespeichert
6. [ ] Lead-Qualifikation (hot/warm/cold) korrekt
7. [ ] E-Mail-Benachrichtigung bei neuem Lead
8. [ ] Tracking-Events werden gesendet
9. [ ] Dashboard zeigt Analytics
10. [ ] Admin sieht alle Mandanten und Leads
