def runInPhp(String cmd) {
	withEnv(['PHP_IMAGE=php:8.2-cli', "RUN_CMD=${cmd}"]) {
		sh '''
			cid=$(docker create -w /app "$PHP_IMAGE" sh -c "$RUN_CMD")
			docker cp . "$cid":/app
			rc=0
			docker start -a "$cid" || rc=$?
			docker rm -f "$cid" >/dev/null
			exit $rc
		'''
	}
}

pipeline {
	agent any

	options {
		timeout(time: 20, unit: 'MINUTES')
		disableConcurrentBuilds()
	}

	triggers {
		githubPush()
		pollSCM('H/5 * * * *')
	}

	environment {
		COMPOSE_PROJECT_NAME = 'series'
		DOCKER_BUILDKIT = '0'
		COMPOSE_DOCKER_CLI_BUILD = '0'
		COMPOSE_BAKE = 'false'
	}

	stages {
		stage('Checkout') {
			steps {
				checkout scm
				sh 'git log -1 --oneline'
			}
		}

		stage('Lint') {
			steps {
				script {
					runInPhp('''find . -name "*.php" -print0 | xargs -0 -n1 php -l > /tmp/lint.log 2>&1 || { grep -v "^No syntax errors" /tmp/lint.log; exit 1; }; echo "PHP lint OK"''')
				}
			}
		}

		stage('Test') {
			steps {
				script {
					runInPhp('curl -fsSL -o /usr/local/bin/phpunit https://phar.phpunit.de/phpunit-10.phar && chmod +x /usr/local/bin/phpunit && phpunit')
				}
			}
		}

		stage('Build') {
			steps {
				sh 'docker build -f Dockerfile.ci -t series-wp:${BUILD_NUMBER} -t series-wp:latest .'
			}
		}

		stage('Deploy') {
			steps {
				sh '[ -f .env ] || cp .env.example .env'
				sh 'docker compose -f docker-compose.ci.yml up -d --build -V --remove-orphans'
			}
		}

		stage('Smoke') {
			steps {
				sh '''
					docker run --rm --network "${COMPOSE_PROJECT_NAME}_default" curlimages/curl:latest \
						-fsSL --retry 12 --retry-all-errors --retry-delay 5 -o /dev/null -w "HTTP %{http_code}\\n" http://wordpress/
				'''
			}
		}
	}

	post {
		success { echo 'Pipeline completed successfully' }
		failure { echo 'Pipeline ended with error' }
	}
}
