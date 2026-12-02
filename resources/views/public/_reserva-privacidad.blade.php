<label class="cita-form__field cita-form__privacidad">
    <input type="checkbox" name="privacidad" value="1" required>
    <span>
        Confirmo que quiero reservar la cita y acepto la
        <a href="{{ route('public.privacidad') }}" target="_blank" rel="noopener">política de privacidad</a>.
    </span>
</label>

<style>
    .cita-form__privacidad {
        display: flex;
        flex-direction: row;
        align-items: flex-start;
        gap: .8rem;
        cursor: pointer;
        line-height: 1.5;
    }
    .cita-form__privacidad input[type="checkbox"] {
        width: 1.8rem;
        height: 1.8rem;
        min-width: 1.8rem;
        margin-top: .2rem;
        accent-color: currentColor;
        cursor: pointer;
    }
    .cita-form__privacidad span { font-size: 1.4rem; }
    .cita-form__privacidad a { text-decoration: underline; }
</style>
