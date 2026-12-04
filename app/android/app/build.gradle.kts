import java.util.Base64

plugins {
    id("com.android.application")
    id("dev.flutter.flutter-gradle-plugin")
}

// The same Flutter build arguments supply the native Firebase initializer.
val flutterDefines = (project.findProperty("dart-defines") as? String)
    .orEmpty().split(',').filter { it.isNotBlank() }
    .map { String(Base64.getDecoder().decode(it), Charsets.UTF_8).split('=', limit = 2) }
    .filter { it.size == 2 }.associate { it[0] to it[1] }
val firebaseResources = mapOf(
    "FIREBASE_APP_ID" to "google_app_id",
    "FIREBASE_API_KEY" to "google_api_key",
    "FIREBASE_PROJECT_ID" to "project_id",
    "FIREBASE_MESSAGING_SENDER_ID" to "gcm_defaultSenderId",
)
val signingVariables = listOf(
    "ADDAR_SIGNING_STORE",
    "ADDAR_SIGNING_STORE_PASSWORD",
    "ADDAR_SIGNING_ALIAS",
    "ADDAR_SIGNING_KEY_PASSWORD",
)
val releaseSigning = signingVariables.associateWith { providers.environmentVariable(it).orNull }

android {
    namespace = "com.addarghor.addar_ghor"
    compileSdk = flutter.compileSdkVersion
    ndkVersion = flutter.ndkVersion

    buildFeatures {
        resValues = true
    }

    compileOptions {
        sourceCompatibility = JavaVersion.VERSION_17
        targetCompatibility = JavaVersion.VERSION_17
    }

    defaultConfig {
        applicationId = "com.addarghor.addar_ghor"
        minSdk = 26
        targetSdk = flutter.targetSdkVersion
        versionCode = flutter.versionCode
        versionName = flutter.versionName
        resValue("string", "release_channel", "development")
        if (firebaseResources.keys.all { !flutterDefines[it].isNullOrBlank() }) {
            firebaseResources.forEach { (define, resource) ->
                resValue("string", resource, flutterDefines.getValue(define))
            }
        }
    }

    signingConfigs {
        if (releaseSigning.values.all { !it.isNullOrBlank() }) {
            create("distribution") {
                storeFile = file(releaseSigning.getValue("ADDAR_SIGNING_STORE")!!)
                storePassword = releaseSigning.getValue("ADDAR_SIGNING_STORE_PASSWORD")
                keyAlias = releaseSigning.getValue("ADDAR_SIGNING_ALIAS")
                keyPassword = releaseSigning.getValue("ADDAR_SIGNING_KEY_PASSWORD")
                enableV1Signing = false
                enableV2Signing = true
                enableV3Signing = true
            }
        }
    }

    buildTypes {
        getByName("release") {
            signingConfig = signingConfigs.findByName("distribution")
            isMinifyEnabled = true
            isShrinkResources = true
            proguardFiles(getDefaultProguardFile("proguard-android-optimize.txt"))
        }
    }

    flavorDimensions += "environment"
    productFlavors {
        create("dev") {
            dimension = "environment"
            applicationIdSuffix = ".dev"
        }
        create("staging") {
            dimension = "environment"
            applicationIdSuffix = ".staging"
        }
        create("prod") {
            dimension = "environment"
        }
        create("direct") {
            dimension = "environment"
            resValue("string", "release_channel", "direct")
        }
        create("play") {
            dimension = "environment"
            resValue("string", "release_channel", "play")
        }
    }
    sourceSets {
        listOf("dev", "staging", "prod", "play").forEach { flavor ->
            getByName(flavor).java.srcDir("src/nonDirect/kotlin")
        }
    }
}

kotlin {
    compilerOptions {
        jvmTarget = org.jetbrains.kotlin.gradle.dsl.JvmTarget.JVM_17
    }
}

flutter {
    source = "../.."
}
