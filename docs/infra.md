# SetelCourt infrastructure runbook

How staging is built and run, step by step, so anyone on the team can understand it, operate it, or rebuild it from scratch.

> **The repo is public.** This file must never contain real secrets. Values in `<ANGLE_BRACKETS>` are placeholders: the real ones live in the password manager.

---

## 1. Overview

```
 Browser ──HTTPS──▶ CloudFront  https://<DIST>.cloudfront.net   (free AWS certificate, no domain)
                      • Function "staging-basic-auth" (viewer request): username/password popup
                      • adds secret header  X-Origin-Verify: <ORIGIN_VERIFY_SECRET>
                        │ HTTP :80
                        ▼
                   EC2 t3.small · Ubuntu 24.04 · Sydney (ap-southeast-2)
                   Security group: port 80 from CloudFront's IP list ONLY. No SSH.
                   /srv/setelcourt/staging   (docker compose project "setelcourt-staging")
                     web (nginx)  ── rejects requests without the right X-Origin-Verify (403)
                       └▶ app (php-fpm)   queue (queue:work)   scheduler (schedule:work)
                            db (mysql:8.4, volume "db")   redis (redis:7-alpine)

 Images:  ECR repo "setelcourt"   tags  <git-sha> (app)  and  <git-sha>-web (nginx)
 Access:  IAM role on the server (no keys), SSM Session Manager (no SSH)
```

**Ideas behind it**

| Idea | Where it shows up |
|---|---|
| **Build once, run anywhere.** The same image runs locally, on staging, and later on production; only `.env` differs. | `docker/prod/Dockerfile`, `deploy/compose.yaml` |
| **Images are named after the git commit**, and tags can't be overwritten (ECR immutable tags). You always know exactly what code is running. | ECR settings |
| **No stored passwords for AWS.** The server uses an IAM role. Your Mac uses `aws login`, which gives temporary credentials. | IAM role `setelcourt-ec2` |
| **No open admin ports.** Server access goes through Session Manager. | Security group, SSM |
| **Only CloudFront can reach the server**, twice over: a network rule, plus a secret header. | Security group + `nginx.conf.template` |

**Environments**

| | Local (dev) | Local prod test | Staging | Production |
|---|---|---|---|---|
| Where | Your Mac | Your Mac (`deploy/`) | AWS EC2, Sydney | not built yet |
| Code | Mounted folder | Image `setelcourt:local` | Image from ECR `:<sha>` | same image as staging |
| Database | MySQL 8.4 container (root `compose.yaml`, `127.0.0.1:3307`) | MySQL 8.4 container | MySQL 8.4 container | TBD |
| URL | `localhost` | `http://localhost:8081` | `https://<DIST>.cloudfront.net` | needs a domain |
| Branch | feature branches | any | `staging` | `main` |

---

## 2. Accounts and ownership

| What | Owner | Notes |
|---|---|---|
| GitHub repo `NazmiIhsan/SetelCourt` | Nazmi | Akmal is a collaborator. Infra PRs go to `staging`; `main` needs Nazmi's approval. |
| AWS account (Free plan, "new AWS experience") | Akmal | Region is **locked to ap-southeast-2 (Sydney)**. Root MFA on; $30 budget alert. Never click "Upgrade plan". |

---

## 3. Docker images (in the repo)

| File | What it does |
|---|---|
| `docker/prod/Dockerfile` | Multi-stage build. `vendor` (composer, no dev deps) → `assets` (npm build) → **`app`** target (php-fpm 8.4 + code baked in) and **`web`** target (nginx + `public/`). |
| `docker/prod/php.ini` | Production PHP: opcache on, `expose_php=Off`, 10 MB uploads. |
| `docker/prod/entrypoint.sh` | Runs `php artisan optimize` at start-up (reads the runtime `.env`). It never migrates or seeds. |
| `docker/prod/nginx.conf.template` | nginx config. `${ORIGIN_VERIFY_SECRET}` is filled in at start-up. When the secret is empty (local), the check is skipped. It re-resolves `app` every 10s, so recreated containers don't cause 502s. |
| `.dockerignore` | Keeps `.env`, `node_modules`, `vendor`, `bootstrap/cache/*.php`, tests etc. out of the image. |
| `deploy/compose.yaml` | Runs the 6 services. Same file locally and on the server. |
| `deploy/.env.example` | Every setting the stack needs, with secrets blank. |

**Test the production stack locally before touching AWS**

```bash
docker build -f docker/prod/Dockerfile --target app -t setelcourt:local .
docker build -f docker/prod/Dockerfile --target web -t setelcourt:local-web .
cp deploy/.env.example deploy/.env      # then fill APP_KEY and DB_PASSWORD
cd deploy && docker compose up -d
docker compose exec app php artisan migrate --force
open http://localhost:8081
```

---

## 4. AWS setup (one time, in the console)

Everything is in **ap-southeast-2 (Sydney)**.

### 4.1 ECR (image storage)
- Repository `setelcourt`: Private, **Immutable** tags, AES-256 encryption, scan on push.
- Lifecycle rule (priority 1): "Keep the newest 20 images". Tag status **Any**; match **Image count more than 20**; action Expire.
  - Use a count, not days: a days rule could delete the image that's currently running.

### 4.2 IAM role for the server: `setelcourt-ec2`
- Trusted entity: AWS service → **EC2**. Check that the *Trust relationships* tab shows `ec2.amazonaws.com`.
- Permissions:
  - `AmazonSSMManagedInstanceCore`: Session Manager access
  - `AmazonEC2ContainerRegistryReadOnly`: pull images
  - Inline policy `ses-send`:
    ```json
    {"Version":"2012-10-17","Statement":[{"Effect":"Allow","Action":["ses:SendEmail","ses:SendRawEmail"],"Resource":"*"}]}
    ```

### 4.3 EC2 instance: `setelcourt-staging`
| Setting | Value | Why |
|---|---|---|
| AMI | Ubuntu Server 24.04 LTS, **64-bit x86** | Matches the `linux/amd64` images and the home PC. |
| Type | `t3.small` (2 vCPU, 2 GB) | Enough for 6 small containers, with swap. |
| Key pair | **None** | Access is through Session Manager. |
| Network | Default VPC, public IP on | CloudFront needs to reach it. |
| Storage | 20 GiB gp3 | |
| IAM instance profile | `setelcourt-ec2` | |
| Credit specification | **Standard** | "Unlimited" can bill extra CPU. |
| Metadata | Enabled, **V2 only**, hop limit **2** | Containers count as one extra hop. |
| Tags | `Name=setelcourt-staging`, `Env=staging` on **Instances and Volumes** | Billing can be filtered by environment. |

**Security group `setelcourt-staging-web`**
- Inbound: **one rule only.** HTTP 80 from prefix list `com.amazonaws.global.cloudfront.origin-facing`.
- No SSH rule. If the console warns "Port 22 is not authorized", that's expected.
- Outbound: all (the default).

### 4.4 Server setup (Session Manager)
Connect: EC2 → Instances → `setelcourt-staging` → **Connect** → **SSM Session Manager** → Connect.

```bash
sudo snap install aws-cli --classic
aws sts get-caller-identity                 # expect assumed-role/setelcourt-ec2/...

sudo apt update && sudo DEBIAN_FRONTEND=noninteractive apt -y full-upgrade
curl -fsSL https://get.docker.com | sudo sh
sudo docker compose version

# 2 GB swap, so MySQL survives memory spikes on a 2 GB machine
sudo fallocate -l 2G /swapfile && sudo chmod 600 /swapfile && sudo mkswap /swapfile && sudo swapon /swapfile
echo '/swapfile none swap sw 0 0' | sudo tee -a /etc/fstab
free -h
```

### 4.5 CloudFront distribution: `setelcourt-staging`
| Setting | Value |
|---|---|
| Origin type | Other |
| Origin domain | The EC2 **Public IPv4 DNS** (`ec2-…ap-southeast-2.compute.amazonaws.com`). CloudFront doesn't accept a bare IP. The instance has an **Elastic IP** (EC2 → Elastic IPs → Allocate → Associate), so this name survives stop/start. Without one, update the origin after every start. |
| Origin protocol | HTTP only, port 80 |
| **Origin custom header** | `X-Origin-Verify` = `<ORIGIN_VERIFY_SECRET>` (Origins tab → Edit → Add header) |
| Default behaviour `*` | Redirect HTTP→HTTPS; methods GET/HEAD/OPTIONS/PUT/POST/PATCH/DELETE; cache policy **CachingDisabled**; origin request policy **AllViewer** |
| Behaviour `/build/*` | Redirect HTTP→HTTPS; GET/HEAD; cache policy **CachingOptimized** |
| WAF | Off (it costs money) |

Pages are **never cached**; otherwise one user's logged-in page could be served to another user. Only the hashed CSS and JS in `/build/` are cached.

Make the origin secret on the Mac with `openssl rand -hex 32` (64 characters). The same value goes into the server `.env` as `ORIGIN_VERIFY_SECRET`.

### 4.6 Basic Auth function: `staging-basic-auth`
Keeps strangers and search engines off staging.

1. Make a password: `openssl rand -hex 12`, and save it as username `staging`.
2. Make the header value the browser will send: `printf 'staging:<PASSWORD>' | base64`
3. CloudFront → Functions → Create. Runtime `cloudfront-js-2.0`:
   ```js
   function handler(event) {
     var request = event.request;
     var expected = "Basic <BASE64_FROM_STEP_2>";   // "Basic " + base64, NOT the plain password
     var auth = request.headers.authorization;

     if (!auth || auth.value !== expected) {
       return {
         statusCode: 401,
         statusDescription: "Unauthorized",
         headers: { "www-authenticate": { value: 'Basic realm="SetelCourt staging"' } }
       };
     }
     return request;
   }
   ```
4. **Save changes**, then **Publish** tab → **Publish function**. Edits aren't live until published.
5. Add association: distribution `setelcourt-staging`, **Viewer request**, behaviour **Default (\*)**.

### 4.7 SES (email): *not done yet*
Staging currently uses `MAIL_MAILER=log`. To switch on email:
- SES → Identities → Create identity → **Email address**, then click the link in the email.
- Sandbox mode only sends **to** verified addresses, at most 200 a day. That suits staging.
- In the server `.env`: `MAIL_MAILER=ses` and `MAIL_FROM_ADDRESS=<verified email>`, then `docker compose up -d`.

### 4.8 GitHub deploy role: `setelcourt-github-deploy`
Lets `.github/workflows/deploy-staging.yml` push to ECR and run `deploy.sh` on the server, with no AWS keys stored in GitHub.

1. **Add the GitHub OIDC provider.** The Free plan hides IAM's *Identity providers* page (and the *Web identity* role option), but the API still works. On the Mac:
   ```bash
   aws iam create-open-id-connect-provider \
     --url https://token.actions.githubusercontent.com \
     --client-id-list sts.amazonaws.com
   ```
   Don't click "Upgrade plan" if the console offers it.
2. **IAM → Roles → Create role** → **Custom trust policy**, and paste:
   ```json
   {"Version":"2012-10-17","Statement":[{
     "Effect":"Allow",
     "Principal":{"Federated":"arn:aws:iam::<ACCOUNT_ID>:oidc-provider/token.actions.githubusercontent.com"},
     "Action":"sts:AssumeRoleWithWebIdentity",
     "Condition":{"StringEquals":{
       "token.actions.githubusercontent.com:aud":"sts.amazonaws.com",
       "token.actions.githubusercontent.com:sub":"repo:NazmiIhsan@127829810/SetelCourt@1302587973:ref:refs/heads/staging"}}
   }]}
   ```
   Skip the permissions page. Name it `setelcourt-github-deploy`.
3. Check the *Trust relationships* tab. The `sub` condition must be exactly `repo:NazmiIhsan@127829810/SetelCourt@1302587973:ref:refs/heads/staging`, so only pushes to `staging` can deploy. GitHub puts the owner's and repo's permanent numeric IDs in `sub`, so a deleted-and-recreated repo with the same name can't use the role. The older format without `@<id>` is rejected. To see exactly what GitHub sends, look up a failed `AssumeRoleWithWebIdentity` event in CloudTrail (*userName* field).
4. Add inline policy `deploy-staging`:
   ```json
   {"Version":"2012-10-17","Statement":[
     {"Sid":"EcrLogin","Effect":"Allow","Action":"ecr:GetAuthorizationToken","Resource":"*"},
     {"Sid":"EcrPush","Effect":"Allow","Action":["ecr:BatchCheckLayerAvailability","ecr:InitiateLayerUpload","ecr:UploadLayerPart","ecr:CompleteLayerUpload","ecr:PutImage","ecr:BatchGetImage","ecr:GetDownloadUrlForLayer","ecr:DescribeImages"],
      "Resource":"arn:aws:ecr:ap-southeast-2:<ACCOUNT_ID>:repository/setelcourt"},
     {"Sid":"FindServer","Effect":"Allow","Action":"ec2:DescribeInstances","Resource":"*"},
     {"Sid":"RunOnStagingOnly","Effect":"Allow","Action":"ssm:SendCommand","Resource":"arn:aws:ec2:ap-southeast-2:<ACCOUNT_ID>:instance/*",
      "Condition":{"StringEquals":{"ssm:resourceTag/Env":"staging"}}},
     {"Sid":"RunShellDocument","Effect":"Allow","Action":"ssm:SendCommand","Resource":"arn:aws:ssm:ap-southeast-2::document/AWS-RunShellScript"},
     {"Sid":"ReadResult","Effect":"Allow","Action":"ssm:GetCommandInvocation","Resource":"*"}
   ]}
   ```
5. GitHub repo **Settings → Secrets and variables → Actions → Variables → New repository variable** (needs repo admin access): `AWS_DEPLOY_ROLE_ARN` = the role's ARN.

---

## 5. Deploying

### 5.0 Automatic (normal way)
Push or merge to `staging`. The **Deploy staging** workflow then:
1. Builds `app` and `web` on GitHub's runner and pushes `:<sha7>` and `:<sha7>-web` to ECR (skipped if they already exist).
2. Finds the running instance named `setelcourt-staging` and, through SSM, downloads `deploy/compose.yaml` and `deploy/deploy.sh` **from the same commit**, then runs `bash deploy.sh <sha7>`.
3. `deploy.sh`: ECR login → pull → `migrate --force` → `up -d` → checks `/up` for 60s → `queue:restart`. If migrations fail, the old version keeps running. If `/up` fails, it switches back to the previous tag (migrations stay applied).

Redeploy without a new commit: Actions → Deploy staging → **Run workflow** (choose branch `staging`). GitHub only shows this button once the workflow file is also on `main`, the default branch. Until then, use **Re-run all jobs** on the latest run.

**Where to see a deploy in AWS**
| Question | Where |
|---|---|
| What ran on the server, and its output? | Systems Manager → **Run Command → Command history** → `deploy <sha>` → instance → Output |
| Which images exist? | ECR → `setelcourt` → Images (`<sha>` and `<sha>-web` per deploy) |
| What's live right now? | On the server: `grep IMAGE_TAG .env` and `docker compose ps` |
| Why did GitHub's sign-in fail? | CloudTrail → Event history → event name `AssumeRoleWithWebIdentity` |

The manual steps below still work. Use them if Actions is down, or to roll back by hand.

### 5.1 On the Mac: build and push

```bash
# once per session: sign in to AWS (temporary credentials, no access keys)
brew install awscli
aws login --region ap-southeast-2
aws configure set region ap-southeast-2
aws sts get-caller-identity

# build for the server's CPU (linux/amd64) and push
cd ~/SetelCourt
git switch staging && git pull && git status     # must be clean
REG=<ACCOUNT_ID>.dkr.ecr.ap-southeast-2.amazonaws.com
TAG=$(git rev-parse --short HEAD)
aws ecr get-login-password --region ap-southeast-2 | docker login --username AWS --password-stdin $REG
docker buildx build --platform linux/amd64 -f docker/prod/Dockerfile --target app -t $REG/setelcourt:$TAG --push .
docker buildx build --platform linux/amd64 -f docker/prod/Dockerfile --target web -t $REG/setelcourt:$TAG-web --push .
aws ecr list-images --repository-name setelcourt --region ap-southeast-2
```

### 5.2 On the server: first time only

```bash
sudo -i
mkdir -p /srv/setelcourt/staging && chmod 700 /srv/setelcourt/staging
cd /srv/setelcourt/staging
curl -fsSL https://raw.githubusercontent.com/NazmiIhsan/SetelCourt/staging/deploy/compose.yaml -o compose.yaml

read -rp  'Image tag: ' TAG
read -rp  'CloudFront domain (no https): ' CF
read -rsp 'ORIGIN_VERIFY_SECRET (hidden): ' SECRET; echo
echo "TAG=$TAG CF=$CF secret length=${#SECRET}"      # length must be 64

cat > .env <<EOF
COMPOSE_PROJECT_NAME=setelcourt-staging
APP_IMAGE=<ACCOUNT_ID>.dkr.ecr.ap-southeast-2.amazonaws.com/setelcourt
IMAGE_TAG=$TAG
HTTP_BIND=0.0.0.0
HTTP_PORT=80
ORIGIN_VERIFY_SECRET=$SECRET

APP_NAME=SetelCourt
APP_ENV=staging
APP_KEY=base64:$(openssl rand -base64 32)
APP_DEBUG=false
APP_URL=https://$CF
APP_TIMEZONE=Asia/Kuala_Lumpur

LOG_CHANNEL=stderr
LOG_LEVEL=info

DB_CONNECTION=mysql
DB_HOST=db
DB_PORT=3306
DB_DATABASE=setelcourt
DB_USERNAME=setelcourt
DB_PASSWORD=$(openssl rand -hex 16)

REDIS_HOST=redis
CACHE_STORE=redis
SESSION_DRIVER=redis
QUEUE_CONNECTION=redis
SESSION_SECURE_COOKIE=true

MAIL_MAILER=log
MAIL_FROM_ADDRESS=noreply@setelcourt.test
MAIL_FROM_NAME=SetelCourt

PAYMENT_DRIVER=dummy
AWS_DEFAULT_REGION=ap-southeast-2
EOF
chmod 600 .env

aws ecr get-login-password --region ap-southeast-2 | docker login --username AWS --password-stdin <ACCOUNT_ID>.dkr.ecr.ap-southeast-2.amazonaws.com
docker compose pull
docker compose up -d
docker compose ps                                     # 6 services Up, db (healthy)

docker compose exec app php artisan migrate --force
docker compose exec app php artisan db:seed --class=RoleSeeder --force
docker compose exec app php artisan admin:create <ADMIN_EMAIL>   # password: 12+ chars, mixed case, a number
```

### 5.3 On the server: updating to a new version

```bash
sudo -i && cd /srv/setelcourt/staging
grep ^IMAGE_TAG .env                                  # note the current tag, in case of rollback
sed -i 's/^IMAGE_TAG=.*/IMAGE_TAG=<NEW_TAG>/' .env
aws ecr get-login-password --region ap-southeast-2 | docker login --username AWS --password-stdin <ACCOUNT_ID>.dkr.ecr.ap-southeast-2.amazonaws.com
docker compose pull
docker compose run --rm app php artisan migrate --force
docker compose up -d
docker compose exec app php artisan queue:restart
```
**Rollback:** set `IMAGE_TAG` back to the old tag and run `docker compose up -d`. Only do this if the new release's migrations are safe to run backwards.

If `deploy/compose.yaml` changed in the repo, run the `curl … -o compose.yaml` line again first.

---

## 6. Daily operations (server)

| Task | Command (after `sudo -i && cd /srv/setelcourt/staging`) |
|---|---|
| Status | `docker compose ps` |
| Logs | `docker compose logs --tail=50 app` (or `web`, `queue`, `scheduler`, `db`) |
| Follow logs live | `docker compose logs -f app` |
| Restart everything | `docker compose up -d` |
| Laravel command | `docker compose exec app php artisan <command>` |
| Memory | `free -h` and `docker stats --no-stream` |
| Demo data (optional) | `docker compose exec app php artisan db:seed --class=DemoSeeder --force` |

⚠️ **Never run `docker compose down -v`.** The `-v` deletes the database volume.

Session Manager disconnects after about 20 minutes idle. Reconnect, then `sudo -i` and `cd /srv/setelcourt/staging`. Running containers aren't affected.

---

## 7. Checks (run after every change to the front door)

```bash
# 1. Basic Auth works: no password → 401, right password → 200
curl -s -o /dev/null -w "%{http_code}\n" https://<DIST>.cloudfront.net/up
curl -s -o /dev/null -w "%{http_code}\n" -u 'staging:<PASSWORD>' https://<DIST>.cloudfront.net/up

# 2. Nobody can skip CloudFront: the direct IP times out
curl -m 5 -I http://<EC2_PUBLIC_IP>/up

# 3. HTTP redirects to HTTPS
curl -s -I http://<DIST>.cloudfront.net | grep -i location
```

To check that the CloudFront header and the server `.env` hold the **same** secret, without showing it, compare these two fingerprints:
```bash
# Mac
aws cloudfront get-distribution-config --id <DIST_ID> \
  --query "DistributionConfig.Origins.Items[0].CustomHeaders.Items[?HeaderName=='X-Origin-Verify'].HeaderValue | [0]" \
  --output text | tr -d '\n' | shasum -a 256 | cut -c1-12
# Server
grep '^ORIGIN_VERIFY_SECRET=' .env | cut -d= -f2- | tr -d '\n' | sha256sum | cut -c1-12
```

---

## 8. Secrets inventory

None of these are ever committed. Each lives in the password manager, plus the place it's used.

| Secret | Made with | Used in |
|---|---|---|
| `ORIGIN_VERIFY_SECRET` | `openssl rand -hex 32` | CloudFront origin header **and** server `.env` (must match) |
| Staging Basic Auth password | `openssl rand -hex 12` | CloudFront function (as base64 of `staging:<password>`) |
| `APP_KEY` | generated on the server | server `.env` |
| `DB_PASSWORD` | generated on the server | server `.env` |
| Staging admin login | chosen at `admin:create` | the app database |
| AWS root login + MFA | — | Akmal's private vault only |

**Rotating** (do it whenever a secret has been pasted somewhere it shouldn't be):
- **Origin secret:** make a new one → update the CloudFront origin header → update `.env` → `docker compose up -d web`. The site returns 403 for a minute or two while the two values differ.
- **Basic Auth:** make a new password → new base64 → edit the function → **Publish**.

---

## 9. Troubleshooting (problems we actually hit)

| Symptom | Cause | Fix |
|---|---|---|
| `Dockerfile cannot be empty` | Files created but not saved | Save the files; check with `wc -c`. |
| Build fails with `Class Laravel\Pail\PailServiceProvider not found` | The Mac's `bootstrap/cache/*.php` (which lists dev packages) was copied into the image | `bootstrap/cache/*.php` in `.dockerignore` |
| `Cannot connect to the Docker daemon` | Docker Desktop not running | `open -a Docker` |
| 502 after an `app` container is recreated | nginx cached the old container IP | `resolver 127.0.0.11` + variable `fastcgi_pass` (already in the template) |
| `aws login` saved a nonsense region | A command was typed at the region prompt | `aws configure set region ap-southeast-2` |
| Session Manager "Port 22 is not authorized" | The **EC2 Instance Connect** card was selected | Pick the **SSM Session Manager** card. Don't open port 22. |
| `service "app" is not running` | `docker compose up -d` hadn't been run | Run it, then retry. |
| Terminal suddenly back at `$` | Session Manager idle timeout | `sudo -i`, then `cd /srv/setelcourt/staging` |
| Login popup keeps rejecting the right password (`x-cache: FunctionGeneratedResponse`, 401) | The function compared against the plain password | `expected` must be `"Basic " + base64("staging:<password>")`; then **Publish** |
| `403 Forbidden` with `server: nginx` | CloudFront isn't sending `X-Origin-Verify`, or the value differs from `.env` | Add or fix the origin custom header; compare the fingerprints (section 7) |
| 502 / 504 from CloudFront | Port 80 rule missing, or `web` down | Check the security group and `docker compose ps` |
| Deploy job: `Could not assume role with OIDC: Not authorized to perform sts:AssumeRoleWithWebIdentity` | (a) The trust policy's `sub` doesn't match what GitHub sends. (b) A typo in the `AWS_DEPLOY_ROLE_ARN` variable: AWS says "not authorized" even when the role doesn't exist | CloudTrail → Event history → event name `AssumeRoleWithWebIdentity`. *userName* is the real `sub`; *Resources* shows the role ARN that was requested. Fix whichever is wrong, then **Re-run all jobs** |
| IAM *Identity providers* page missing / "upgrade plan" | Free plan hides some console pages | Use the CLI (§4.8 step 1). Never upgrade |
| ECR pull says `no basic auth credentials` | The ECR login token expired (12 hours) | Run the `aws ecr get-login-password … docker login …` line again |

---

## 10. Still to do

- [ ] Add the `X-Origin-Verify` header on the CloudFront origin and confirm the site loads
- [ ] **Rotate** the origin secret and the Basic Auth password (both were exposed in a chat)
- [x] Elastic IP for the instance, then update the CloudFront origin domain (the public IP changes on stop/start)
- [ ] SES: verify the sender email, switch `MAIL_MAILER=ses`
- [x] `deploy/.env.example`: change `AWS_DEFAULT_REGION` to `ap-southeast-2`
- [ ] CloudWatch alarm (status check → recover) + SNS email
- [ ] TablePlus on the staging DB through an SSM port-forwarding tunnel. Use **local port 3308**, because 3307 is the local dev MySQL.
- [ ] **Before any real data:** backups (Data Lifecycle Manager daily EBS snapshots, and/or nightly `mysqldump` to S3), and turn off *DeleteOnTermination* on the root volume. Today MySQL lives only on the instance's EBS disk, and terminating the instance deletes it.
- [x] **CD:** `deploy-staging.yml` (GitHub OIDC → build → ECR → SSM runs `deploy.sh`), `deploy/deploy.sh` with health check and rollback
- [ ] **CI:** `ci.yml` (Pint, PHPUnit, Vite build) on pull requests, CODEOWNERS
- [ ] Branch protection on `staging` and `main` (Nazmi)
